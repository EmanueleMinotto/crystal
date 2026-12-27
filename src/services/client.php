<?php

/**
 * Client for HTTP requests to other servers: APIs, webhooks...
 *
 * It uses the `curl` extension when available, PHP streams otherwise (they
 * need `allow_url_fopen`). Only `http` and `https` URLs are accepted, also
 * after a redirect, and the certificates of HTTPS servers are verified.
 *
 * An unreachable server is a `RuntimeException`; error statuses (4xx and 5xx)
 * are not exceptions, check them with `ok()` or `status()` of the response.
 *
 * The URL of a request should never be built from the input of a user without
 * checking it: the server would make requests on behalf of the visitor.
 */
$deps['client'] = new class () {
    /**
     * Statuses of the responses worth a second attempt, see the `retries` option.
     *
     * @var int[]
     */
    private $retryStatuses = [429, 502, 503, 504];

    /**
     * Send a request.
     *
     * Options:
     * - query: array added to the query string
     * - headers: array of name => value
     * - json: data sent as JSON, with the `Content-Type` header
     * - form: array sent as `application/x-www-form-urlencoded`
     * - body: raw body, a string
     * - bearer: token of the `Authorization` header
     * - timeout: seconds, 10 by default
     * - redirects: maximum number of redirects followed, 5 by default (0 to follow none)
     * - retries: other attempts after a connection error or a 429, 502, 503 or 504 status, 0 by default.
     *   They repeat the whole request: use them with idempotent requests
     * - retry_delay: milliseconds before the first retry, doubled on each one, 200 by default
     * - curl: false to use PHP streams even when the `curl` extension is available
     * - public_only: true to refuse hosts resolving to private or reserved addresses (loopback, `10.0.0.0/8`,
     *   `192.168.0.0/16`, link-local like the metadata of the clouds, ...), also in redirects, when the URL comes from
     *   a user (SSRF). Needs the `curl` extension, `false` by default
     * - max_size: maximum size of the body in bytes, a larger response throws RuntimeException, 0 for no limit (default)
     *
     * @param string $method  HTTP method
     * @param string $url     Absolute URL, `http` or `https`
     * @param array  $options Options
     *
     * @throws InvalidArgumentException For invalid URLs, headers and options
     * @throws RuntimeException         When the server can't be reached or there is no transport
     *
     * @return object Response with `status()`, `ok()`, `header($name)`, `headers()`, `body()` and `json()`
     */
    public function request(string $method, string $url, array $options = [])
    {
        $options += ['timeout' => 10, 'redirects' => 5, 'retries' => 0, 'retry_delay' => 200, 'curl' => true, 'public_only' => false, 'max_size' => 0];
        $unknown = array_diff(array_keys($options), ['query', 'headers', 'json', 'form', 'body', 'bearer', 'timeout', 'redirects', 'retries', 'retry_delay', 'curl', 'public_only', 'max_size']);

        if ($unknown) {
            throw new InvalidArgumentException('Unknown option: '.implode(', ', $unknown));
        }

        $method = strtoupper($method);
        $headers = (array) ($options['headers'] ?? []);
        $body = (string) ($options['body'] ?? '');

        if (isset($options['json'])) {
            $body = json_encode($options['json']);
            $headers += ['Content-Type' => 'application/json', 'Accept' => 'application/json'];

            if (false === $body) {
                throw new InvalidArgumentException('Unable to encode the JSON body: '.json_last_error_msg());
            }
        } elseif (isset($options['form'])) {
            $body = http_build_query((array) $options['form'], '', '&');
            $headers += ['Content-Type' => 'application/x-www-form-urlencoded'];
        }

        if (isset($options['bearer'])) {
            $headers['Authorization'] = 'Bearer '.$options['bearer'];
        }

        if (!empty($options['query'])) {
            $url .= (false === strpos($url, '?') ? '?' : '&').http_build_query((array) $options['query'], '', '&');
        }

        $lines = [];

        foreach ($headers as $name => $value) {
            $line = $name.': '.$value;

            if (!preg_match('/^[A-Za-z0-9-]+$/', (string) $name) || preg_match('/[\r\n]/', (string) $value)) {
                throw new InvalidArgumentException('Invalid header: '.$name);
            }

            $lines[] = $line;
        }

        if (!preg_match('~^https?://[^\s]+$~i', $url)) {
            throw new InvalidArgumentException('Only absolute http and https URLs are accepted: '.$url);
        }

        $attempts = 1 + max(0, (int) $options['retries']);
        $delay = max(0, (int) $options['retry_delay']);

        for ($attempt = 1; ; $attempt++) {
            try {
                $response = $options['public_only']
                    ? $this->sendToPublicHosts($method, $url, $lines, $body, max(1, (int) $options['timeout']), max(0, (int) $options['redirects']), null, max(0, (int) $options['max_size']))
                    : $this->send($method, $url, $lines, $body, max(1, (int) $options['timeout']), max(0, (int) $options['redirects']), (bool) $options['curl'], [], max(0, (int) $options['max_size']));
            } catch (RuntimeException $e) {
                if ($attempt >= $attempts) {
                    throw $e;
                }

                $response = null;
            }

            if ($response && !($attempt < $attempts && in_array($response->status(), $this->retryStatuses, true))) {
                return $response;
            }

            usleep($delay * 1000);
            $delay *= 2;
        }
    }

    public function get(string $url, array $options = [])
    {
        return $this->request('GET', $url, $options);
    }

    public function post(string $url, array $options = [])
    {
        return $this->request('POST', $url, $options);
    }

    public function put(string $url, array $options = [])
    {
        return $this->request('PUT', $url, $options);
    }

    public function patch(string $url, array $options = [])
    {
        return $this->request('PATCH', $url, $options);
    }

    public function delete(string $url, array $options = [])
    {
        return $this->request('DELETE', $url, $options);
    }

    /**
     * Perform a single attempt with the available transport.
     *
     * @param string[] $lines   Header lines
     * @param string[] $resolve Entries `host:port:address` of curl: the connection goes to that address
     * @param int      $maxSize Maximum size of the body in bytes, 0 for no limit
     */
    private function send(string $method, string $url, array $lines, string $body, int $timeout, int $redirects, bool $useCurl, array $resolve = [], int $maxSize = 0, int $followed = 0)
    {
        $raw = [];

        if ($useCurl && function_exists('curl_init')) {
            $curl = curl_init($url);
            curl_setopt_array($curl, [
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_RETURNTRANSFER => 0 === $maxSize,
                CURLOPT_HTTPHEADER => $lines,
                CURLOPT_USERAGENT => 'crystal',
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_CONNECTTIMEOUT => $timeout,
                CURLOPT_FOLLOWLOCATION => $redirects > 0,
                CURLOPT_MAXREDIRS => $redirects,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_NOBODY => 'HEAD' === $method,
                CURLOPT_HEADERFUNCTION => function ($curl, $line) use (&$raw) {
                    $raw[] = $line;

                    return strlen($line);
                },
            ]);

            if ('' !== $body) {
                curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
            }

            if ($resolve) {
                curl_setopt($curl, CURLOPT_RESOLVE, $resolve);
            }

            $received = '';

            if ($maxSize > 0) {
                // the transfer is aborted when the body passes the limit
                curl_setopt($curl, CURLOPT_WRITEFUNCTION, function ($curl, $chunk) use (&$received, $maxSize) {
                    $received .= $chunk;

                    return strlen($received) > $maxSize ? -1 : strlen($chunk);
                });
            }

            $content = curl_exec($curl);

            if ($maxSize > 0 && strlen($received) > $maxSize) {
                throw new RuntimeException('Request failed: the response is larger than '.$maxSize.' bytes.');
            }

            if (false === $content) {
                throw new RuntimeException('Request failed: '.curl_error($curl));
            }

            if ($maxSize > 0) {
                $content = $received;
            }

            return $this->response((int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE), $raw, (string) $content);
        }

        if (!ini_get('allow_url_fopen')) {
            throw new RuntimeException('The curl extension or allow_url_fopen are needed to send requests.');
        }

        $context = stream_context_create(['http' => [
            'method' => $method,
            'header' => implode("\r\n", array_merge(['User-Agent: crystal'], $lines)),
            'content' => $body,
            'timeout' => $timeout,
            'ignore_errors' => true,
            // followed here: PHP would send the credentials to the other hosts too
            'follow_location' => 0,
        ]]);

        // the headers are read from the stream: `$http_response_header` is deprecated since PHP 8.5
        $stream = @fopen($url, 'r', false, $context);

        if (false === $stream) {
            $error = error_get_last();

            throw new RuntimeException('Request failed: '.($error['message'] ?? 'unknown error'));
        }

        $content = stream_get_contents($stream, $maxSize > 0 ? $maxSize + 1 : -1);

        if ($maxSize > 0 && strlen((string) $content) > $maxSize) {
            fclose($stream);

            throw new RuntimeException('Request failed: the response is larger than '.$maxSize.' bytes.');
        }
        $received = (array) (stream_get_meta_data($stream)['wrapper_data'] ?? []);
        fclose($stream);

        $response = $this->response(0, $received, (string) $content);
        $step = $redirects > 0 ? $this->followRedirect($response, $url, $method, $body, $lines, false) : null;

        if (is_null($step)) {
            return $response;
        }

        if ($followed >= $redirects) {
            throw new RuntimeException('Request failed: too many redirects.');
        }

        list($url, $method, $body, $lines) = $step;

        return $this->send($method, $url, $lines, $body, $timeout, $redirects, false, [], $maxSize, $followed + 1);
    }

    /**
     * Perform a request following the redirects one by one: every host must resolve to public addresses only.
     *
     * The connection goes to the address that was checked (`CURLOPT_RESOLVE`), so the name can't resolve to another one
     * when curl connects. The `Authorization`, `Proxy-Authorization` and `Cookie` headers aren't sent to another host.
     *
     * @param string[]      $lines Header lines
     * @param callable|null $send  Replaces `send()`, to test the redirects without a network
     */
    private function sendToPublicHosts(string $method, string $url, array $lines, string $body, int $timeout, int $redirects, $send = null, int $maxSize = 0)
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('The public_only option needs the curl extension.');
        }

        for ($hop = 0; ; $hop++) {
            $parts = parse_url($url);
            $host = trim((string) ($parts['host'] ?? ''), '[]');
            $port = $parts['port'] ?? ('https' === strtolower($parts['scheme']) ? 443 : 80);

            $response = call_user_func($send ?? [$this, 'send'], $method, $url, $lines, $body, $timeout, 0, true, [$host.':'.$port.':'.$this->publicAddress($host)], $maxSize);
            $step = $this->followRedirect($response, $url, $method, $body, $lines, $hop >= $redirects);

            if (is_null($step)) {
                return $response;
            }

            list($url, $method, $body, $lines) = $step;
        }
    }

    /**
     * Request that follows a redirect.
     *
     * @param object   $response Response with `status()` and `header()`
     * @param string[] $lines    Header lines
     * @param bool     $last     Whether the redirects allowed are over
     *
     * @throws RuntimeException When the redirect doesn't go to an http or https URL
     *
     * @return array|null URL, method, body and header lines of the next request, null when the response isn't followed
     */
    private function followRedirect($response, string $url, string $method, string $body, array $lines, bool $last)
    {
        $location = $response->header('Location');

        if ($last || $response->status() < 301 || $response->status() > 308 || 304 === $response->status() || is_null($location)) {
            return null;
        }

        $next = $this->location($url, $location);

        if (!preg_match('~^https?://[^\s]+$~i', $next)) {
            throw new RuntimeException('Request failed: redirect to an URL that isn\'t http or https.');
        }

        // the credentials stay with the host that was asked for
        if (strtolower((string) parse_url($next, PHP_URL_HOST)) !== strtolower((string) parse_url($url, PHP_URL_HOST))) {
            $lines = array_values(array_filter($lines, function ($line) {
                return !preg_match('/^(Authorization|Proxy-Authorization|Cookie):/i', $line);
            }));
        }

        // like browsers and curl do, except for 307 and 308
        if (!in_array($response->status(), [307, 308], true) && !in_array($method, ['GET', 'HEAD'], true)) {
            $method = 'GET';
            $body = '';
        }

        return [$next, $method, $body, $lines];
    }

    /**
     * The address a host resolves to, when all of them are public.
     *
     * @throws RuntimeException When the host doesn't resolve or one of its addresses is private or reserved
     */
    private function publicAddress(string $host): string
    {
        // curl is pinned to one of these (IPv4) addresses, so the AAAA records of the name are never used
        $addresses = false !== filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (array) @gethostbynamel($host);

        if (!$addresses) {
            throw new RuntimeException('Request failed: the host '.$host.' can\'t be resolved.');
        }

        foreach ($addresses as $address) {
            // PHP's filters don't cover the shared address space 100.64.0.0/10 (RFC 6598)
            $shared = 0x64400000 === (ip2long($address) & 0xFFC00000);

            if ($shared || false === filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new RuntimeException('Request failed: the host '.$host.' is a private or reserved address.');
            }
        }

        return $addresses[0];
    }

    /**
     * Absolute URL of the `Location` header of a response.
     */
    private function location(string $base, string $location): string
    {
        if (preg_match('~^[a-z][a-z0-9+.-]*:~i', $location)) {
            return $location;
        }

        $parts = parse_url($base);
        $origin = $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

        if (0 === strpos($location, '//')) {
            return $parts['scheme'].':'.$location;
        }

        if (0 === strpos($location, '/')) {
            return $origin.$location;
        }

        $directory = substr($parts['path'] ?? '/', 0, (int) strrpos($parts['path'] ?? '/', '/') + 1);

        return $origin.$directory.$location;
    }

    /**
     * Build the response, from the header lines of the last response of a redirect chain.
     *
     * @param int      $status Status code, taken from the status line when 0
     * @param string[] $raw    Header lines, status lines included
     */
    private function response(int $status, array $raw, string $body)
    {
        $headers = [];

        foreach ($raw as $line) {
            $line = trim($line);

            if (0 === strncasecmp($line, 'HTTP/', 5)) {
                // a new response, after a redirect
                $headers = [];
                $status = preg_match('~^HTTP/\S+\s+(\d{3})~i', $line, $match) && ($status < 1 || !function_exists('curl_init')) ? (int) $match[1] : $status;
            } elseif (false !== strpos($line, ':')) {
                list($name, $value) = explode(':', $line, 2);
                $name = strtolower(trim($name));
                $headers[$name] = isset($headers[$name]) ? $headers[$name].', '.trim($value) : trim($value);
            }
        }

        return new class ($status, $headers, $body) {
            private $status;
            private $headers;
            private $body;

            public function __construct(int $status, array $headers, string $body)
            {
                $this->status = $status;
                $this->headers = $headers;
                $this->body = $body;
            }

            public function status(): int
            {
                return $this->status;
            }

            /**
             * Whether the status is 2xx.
             */
            public function ok(): bool
            {
                return $this->status >= 200 && $this->status < 300;
            }

            /**
             * Response header, names are case insensitive.
             *
             * @return string|null
             */
            public function header(string $name)
            {
                return $this->headers[strtolower($name)] ?? null;
            }

            /**
             * All the headers, lowercase name => value.
             */
            public function headers(): array
            {
                return $this->headers;
            }

            public function body(): string
            {
                return $this->body;
            }

            /**
             * Decoded JSON body, null when it isn't valid JSON.
             *
             * @return mixed
             */
            public function json()
            {
                return json_decode($this->body, true);
            }
        };
    }
};
