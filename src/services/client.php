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
        $options += ['timeout' => 10, 'redirects' => 5, 'retries' => 0, 'retry_delay' => 200, 'curl' => true];
        $unknown = array_diff(array_keys($options), ['query', 'headers', 'json', 'form', 'body', 'bearer', 'timeout', 'redirects', 'retries', 'retry_delay', 'curl']);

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
                $response = $this->send($method, $url, $lines, $body, max(1, (int) $options['timeout']), max(0, (int) $options['redirects']), (bool) $options['curl']);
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
     * @param string[] $lines Header lines
     */
    private function send(string $method, string $url, array $lines, string $body, int $timeout, int $redirects, bool $useCurl)
    {
        $raw = [];

        if ($useCurl && function_exists('curl_init')) {
            $curl = curl_init($url);
            curl_setopt_array($curl, [
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_RETURNTRANSFER => true,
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

            $content = curl_exec($curl);

            if (false === $content) {
                throw new RuntimeException('Request failed: '.curl_error($curl));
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
            'follow_location' => $redirects > 0,
            'max_redirects' => max(1, $redirects),
        ]]);

        $content = @file_get_contents($url, false, $context);

        // the variable is deprecated since PHP 8.5, its name can't be written
        $local = get_defined_vars();
        $received = function_exists('http_get_last_response_headers')
            ? (array) http_get_last_response_headers()
            : (array) ($local['http_response_header'] ?? []);

        if (false === $content && empty($received)) {
            $error = error_get_last();

            throw new RuntimeException('Request failed: '.($error['message'] ?? 'unknown error'));
        }

        return $this->response(0, $received, (string) $content);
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

            if (0 === stripos($line, 'HTTP/')) {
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
