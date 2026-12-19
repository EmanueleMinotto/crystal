<?php

/**
 * Middlewares for the HTTP side of an application: maintenance mode,
 * gzip compression, HTTP caching, security headers, idempotent requests, request tracing, deprecated routes and signed webhooks.
 *
 * They're used like the other middlewares (see the middleware service):
 *
 *     $mf->get('/', $mf('middleware')->wrap($callback, $mf('http')->compress(), $mf('http')->cache(300)));
 */
$deps['http'] = new class ($deps) {
    /**
     * Dynamic set of dependencies, used to retrieve the response and errors services.
     *
     * @var array
     */
    private $deps;

    /**
     * Types of the responses worth compressing, the other ones (images, archives...) already are.
     *
     * @var string
     */
    private $compressible = '#^(text/|application/(json|javascript|xml|x-javascript|rss\+xml|atom\+xml|manifest\+json)|image/svg\+xml|[a-z]+/[a-z.-]+\+(json|xml))#i';

    /**
     * @param array $deps Dynamic set of dependencies.
     */
    public function __construct(array &$deps = [])
    {
        $this->deps = &$deps;
    }

    /**
     * Middleware answering 503 while a file exists: create the file to enter the
     * maintenance mode and delete it to leave it.
     *
     * @param string   $flag       Path of the file
     * @param int      $retryAfter Seconds in the `Retry-After` header
     * @param string[] $allow      IP addresses still served, like the ones of the developers
     *
     * @return callable
     */
    public function maintenance(string $flag, int $retryAfter = 600, array $allow = [])
    {
        return function ($request, callable $next) use ($flag, $retryAfter, $allow) {
            if (!is_file($flag) || in_array((string) $request->ip(), $allow, true)) {
                return $next();
            }

            $errors = $this->deps['errors'] ?? null;

            $response = is_object($errors) && method_exists($errors, 'response')
                ? $errors->response(503)
                : $this->service('response')->setStatus(503)->setBody('Service Unavailable');

            return $response->setHeader('Retry-After', (string) max(0, $retryAfter));
        };
    }

    /**
     * Middleware compressing the body with gzip, when the client accepts it.
     *
     * Responses that are small, already encoded, without body or not compressible
     * (images, archives...) are left alone. It needs the `zlib` extension: without it
     * nothing is compressed.
     *
     * @param int $minSize Minimum size of the body in bytes
     * @param int $level   Compression level from 1 (fast) to 9 (small)
     *
     * @return callable
     */
    public function compress(int $minSize = 1024, int $level = 6)
    {
        return function ($request, callable $next) use ($minSize, $level) {
            $response = $next();

            if (!function_exists('gzencode')) {
                return $response;
            }

            // the cache must keep the compressed and the plain versions apart, even for the plain one
            $this->vary($response, 'Accept-Encoding');

            if (!$this->acceptsGzip((string) $request->header('Accept-Encoding', ''))) {
                return $response;
            }

            $type = (string) $response->header('Content-Type');
            $body = $response->body();

            if (
                !is_null($response->header('Content-Encoding'))
                || in_array($response->status(), [204, 304], true)
                || $response->status() < 200
                || strlen($body) < $minSize
                || ('' !== $type && !preg_match($this->compressible, $type))
            ) {
                return $response;
            }

            $compressed = gzencode($body, max(1, min(9, $level)));

            if (false === $compressed) {
                return $response;
            }

            return $response
                ->setBody($compressed)
                ->setHeader('Content-Encoding', 'gzip')
                ->removeHeader('Content-Length');
        };
    }

    /**
     * Middleware setting the HTTP cache headers of the successful GET and HEAD responses,
     * the ones already having a `Cache-Control` header (set by the callback) aren't changed.
     *
     * With an entity tag the clients ask whether the response changed and receive a 304
     * without body when it didn't, see `setEtag()` of the response.
     *
     * @param int  $seconds How long the response is fresh, 0 to always ask the server (`no-cache`)
     * @param bool $public  Whether shared caches (proxies, CDNs) can store it: use false for pages of a logged in user
     * @param bool $etag    Whether to set the entity tag (hash of the body) when the callback didn't
     *
     * @return callable
     */
    public function cache(int $seconds = 0, bool $public = true, bool $etag = true)
    {
        return function ($request, callable $next) use ($seconds, $public, $etag) {
            $response = $next();

            if (
                !in_array(strtoupper((string) $request->method()), ['GET', 'HEAD'], true)
                || $response->status() < 200
                || $response->status() > 299
                || !is_null($response->header('Cache-Control'))
            ) {
                return $response;
            }

            if ($etag && is_null($response->etag())) {
                $response->setEtag();
            }

            return $response->setHeader(
                'Cache-Control',
                ($public ? 'public' : 'private').($seconds > 0 ? ', max-age='.$seconds : ', no-cache')
            );
        };
    }

    /**
     * Middleware adding the headers that harden the browsers' behaviour: `X-Content-Type-Options`,
     * `Referrer-Policy`, `X-Frame-Options`, `Strict-Transport-Security` (HTTPS only), and, when
     * requested, `Content-Security-Policy`, `Permissions-Policy`, the cross-origin policies and
     * the Fetch Metadata resource isolation (RFC 6797, W3C CSP 3, Permissions Policy, Fetch Metadata).
     *
     * The headers already set by the callback are kept. A value of `false` removes a header.
     *
     * Options:
     *
     *   nosniff        bool          `X-Content-Type-Options: nosniff` (default true)
     *   referrer       string|false  `Referrer-Policy` (default `strict-origin-when-cross-origin`)
     *   frame          string|false  `X-Frame-Options`, `DENY` or `SAMEORIGIN` (default `SAMEORIGIN`)
     *   hsts           int|false     seconds of `Strict-Transport-Security`, sent on HTTPS only (default 15552000)
     *   subdomains     bool          add `includeSubDomains` to HSTS (default false)
     *   preload        bool          add `preload` to HSTS, see hstspreload.org (default false)
     *   csp            array|string|false  `Content-Security-Policy`, directives as `['script-src' => ["'self'", '{nonce}']]`:
     *                                `{nonce}` becomes a new `'nonce-...'` source, also stored in the request
     *                                attribute `csp_nonce` (default false)
     *   csp_report_only bool         send `Content-Security-Policy-Report-Only` instead (default false)
     *   permissions    array|string|false  `Permissions-Policy`, like `['camera' => [], 'geolocation' => ['self']]` (default false)
     *   coop           string|false  `Cross-Origin-Opener-Policy`, like `same-origin` (default false)
     *   corp           string|false  `Cross-Origin-Resource-Policy`, like `same-site` (default false)
     *   fetch_metadata bool          answer 403 to cross-site requests that aren't navigations (default false)
     *
     * @param array $options See above
     *
     * @return callable
     */
    public function security(array $options = [])
    {
        $options += [
            'nosniff' => true,
            'referrer' => 'strict-origin-when-cross-origin',
            'frame' => 'SAMEORIGIN',
            'hsts' => 15552000,
            'subdomains' => false,
            'preload' => false,
            'csp' => false,
            'csp_report_only' => false,
            'permissions' => false,
            'coop' => false,
            'corp' => false,
            'fetch_metadata' => false,
        ];

        return function ($request, callable $next) use ($options) {
            if ($options['fetch_metadata'] && !$this->isSameSiteRequest($request)) {
                return $this->error(403, 'Forbidden');
            }

            $csp = $options['csp'];

            if (is_array($csp) || (is_string($csp) && '' !== $csp)) {
                $nonce = base64_encode(random_bytes(16));
                $request->setAttribute('csp_nonce', $nonce);
                $csp = str_replace('{nonce}', "'nonce-".$nonce."'", $this->directives($csp));
            }

            $response = $next();

            $headers = [
                'X-Content-Type-Options' => $options['nosniff'] ? 'nosniff' : false,
                'Referrer-Policy' => $options['referrer'],
                'X-Frame-Options' => $options['frame'],
                'Strict-Transport-Security' => $options['hsts'] && $request->isSecure()
                    ? 'max-age='.max(0, (int) $options['hsts'])
                        .($options['subdomains'] ? '; includeSubDomains' : '')
                        .($options['preload'] ? '; preload' : '')
                    : false,
                ($options['csp_report_only'] ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy') => $csp,
                'Permissions-Policy' => is_array($options['permissions']) ? $this->permissions($options['permissions']) : $options['permissions'],
                'Cross-Origin-Opener-Policy' => $options['coop'],
                'Cross-Origin-Resource-Policy' => $options['corp'],
            ];

            foreach ($headers as $name => $value) {
                if (is_string($value) && '' !== $value && is_null($response->header($name))) {
                    $response->setHeader($name, $value);
                }
            }

            return $response;
        };
    }

    /**
     * Whether an `Accept-Encoding` header accepts gzip (`gzip;q=0` doesn't).
     */
    private function acceptsGzip(string $header): bool
    {
        foreach (explode(',', $header) as $coding) {
            $parts = explode(';', trim($coding));

            if ('gzip' !== strtolower(trim($parts[0])) && 'x-gzip' !== strtolower(trim($parts[0]))) {
                continue;
            }

            foreach (array_slice($parts, 1) as $parameter) {
                if (preg_match('/^\s*q\s*=\s*([0-9.]+)\s*$/i', $parameter, $match) && (float) $match[1] <= 0) {
                    return false;
                }
            }

            return true;
        }

        return false;
    }

    /**
     * Middleware making the requests that create things safe to retry (IETF draft "The Idempotency-Key
     * HTTP Header Field"): the client sends a unique `Idempotency-Key` and, when a request is repeated
     * (a timeout, a double click), it receives the stored response instead of the route being invoked again.
     *
     * - the same key with a different request (method, path, query or body) is answered with 422
     * - the same key while the first request is still running is answered with 409
     * - responses with a 5xx status aren't stored, so the client can retry
     * - replayed responses have the `Idempotent-Replayed: true` header
     * - only the status, headers and body are stored: cookies and files aren't
     *
     * The responses are stored with the cache service, which must be shared between requests (not
     * the array driver). Keys are checked without locks, so two simultaneous requests with the same
     * key could both run.
     *
     * Options:
     *
     *   methods   string[]       methods checked (default `POST` and `PATCH`)
     *   required  bool           answer 400 when the header is missing (default false)
     *   scope     callable|null  receives the request and returns who owns the key, like the user id:
     *                            clients that share a key would otherwise receive each other's responses
     *   lock      int            seconds a request can take before the key is released (default 60)
     *
     * @param int   $ttl     Seconds the responses are stored
     * @param array $options See above
     *
     * @return callable
     */
    public function idempotent(int $ttl = 86400, array $options = [])
    {
        $options += ['methods' => ['POST', 'PATCH'], 'required' => false, 'scope' => null, 'lock' => 60];
        $methods = array_map('strtoupper', (array) $options['methods']);

        return function ($request, callable $next) use ($ttl, $options, $methods) {
            if (!in_array(strtoupper((string) $request->method()), $methods, true)) {
                return $next();
            }

            $key = $request->header('Idempotency-Key');

            if (is_null($key) || '' === trim($key)) {
                return $options['required'] ? $this->error(400, 'Bad Request') : $next();
            }

            $key = trim($key);

            // the draft limits the key to a string of printable characters
            if (strlen($key) > 255 || !preg_match('/^[\x21-\x7e ]+$/', $key)) {
                return $this->error(400, 'Bad Request');
            }

            $cache = $this->service('cache');
            $scope = is_null($options['scope']) ? '' : (string) call_user_func($options['scope'], $request);
            $id = 'crystal_idempotency.'.sha1($scope."\0".$key."\0".strtoupper((string) $request->method())."\0".$request->path());
            $fingerprint = sha1(http_build_query((array) $request->query())."\0".$request->body());
            $stored = $cache->get($id);

            if (is_array($stored)) {
                if (($stored['fingerprint'] ?? null) !== $fingerprint) {
                    return $this->error(422, 'Unprocessable Content');
                }

                if (!isset($stored['status'])) {
                    return $this->error(409, 'Conflict');
                }

                $response = $this->service('response')->setStatus((int) $stored['status'])->setBody((string) $stored['body']);

                foreach ($stored['headers'] as $name => $value) {
                    $response->setHeader($name, $value);
                }

                return $response->setHeader('Idempotent-Replayed', 'true');
            }

            // the key is reserved while the route runs
            $cache->set($id, ['fingerprint' => $fingerprint], max(1, (int) $options['lock']));

            try {
                $response = $next();
            } catch (\Throwable $exception) {
                $cache->delete($id);

                throw $exception;
            }

            if ($response->status() >= 500) {
                $cache->delete($id);

                return $response;
            }

            $cache->set($id, [
                'fingerprint' => $fingerprint,
                'status' => $response->status(),
                'headers' => $response->headers(),
                'body' => $response->body(),
            ], max(1, $ttl));

            return $response;
        };
    }

    /**
     * Middleware identifying the requests, to follow them in the logs of the servers involved:
     * the identifier (see `id()` of the request) is sent in the `X-Request-Id` header of the response,
     * and it's added with the trace id of the W3C Trace Context (`traceparent` header) to the
     * context of the logger as `request_id` and `trace_id`.
     *
     * @return callable
     */
    public function tracing()
    {
        return function ($request, callable $next) {
            $id = $request->id();
            $trace = explode('-', $request->traceparent());
            $logger = $this->deps['logger'] ?? null;

            if (is_object($logger) && method_exists($logger, 'addContext')) {
                $logger->addContext('request_id', $id);
                $logger->addContext('trace_id', $trace[1]);
            }

            $response = $next();

            return is_null($response->header('X-Request-Id')) ? $response->setHeader('X-Request-Id', $id) : $response;
        };
    }

    /**
     * Middleware announcing that a route (or a group of routes, like an old version of an API) is
     * deprecated and will be removed: clients and monitoring tools can read the `Deprecation` header
     * (RFC 9745, the date it was deprecated as `@timestamp`), the `Sunset` header (RFC 8594, the date it stops
     * working) and the `Link` header with the `deprecation` (documentation), `successor-version` and `sunset` relations.
     *
     * Options (dates are timestamps, `DateTimeInterface` objects or strings like `2027-01-31`):
     *
     *   since     date           when it was deprecated (default now, so the `Deprecation` header is always sent)
     *   sunset    date           when it will be removed
     *   link      string         address of the documentation or the migration guide
     *   successor string         address of the replacement
     *   gone      bool           answer 410 after the sunset date (default false)
     *
     * @param array $options See above
     *
     * @return callable
     *
     * @throws InvalidArgumentException When a date isn't valid
     */
    public function deprecated(array $options = [])
    {
        $since = $this->timestamp($options['since'] ?? time());
        $sunset = isset($options['sunset']) ? $this->timestamp($options['sunset']) : null;

        return function ($request, callable $next) use ($options, $since, $sunset) {
            $response = !empty($options['gone']) && !is_null($sunset) && time() >= $sunset
                ? $this->error(410, 'Gone')
                : $next();

            $links = [];

            foreach (['link' => 'deprecation', 'successor' => 'successor-version'] as $option => $relation) {
                if (!empty($options[$option]) && !preg_match('/[<>"\x00-\x1f\x7f]/', $options[$option])) {
                    $links[] = '<'.$options[$option].'>; rel="'.$relation.'"';
                }
            }

            if (!is_null($sunset) && !empty($options['link']) && !preg_match('/[<>"\x00-\x1f\x7f]/', $options['link'])) {
                $links[] = '<'.$options['link'].'>; rel="sunset"';
            }

            $response->setHeader('Deprecation', '@'.$since);

            if (!is_null($sunset)) {
                $response->setHeader('Sunset', gmdate('D, d M Y H:i:s', $sunset).' GMT');
            }

            if (!empty($links)) {
                $current = (string) $response->header('Link');
                $response->setHeader('Link', ('' === $current ? '' : $current.', ').implode(', ', $links));
            }

            return $response;
        };
    }

    /**
     * Timestamp of a date.
     *
     * @param int|string|\DateTimeInterface $time
     *
     * @throws InvalidArgumentException When it's not a date
     */
    private function timestamp($time): int
    {
        if ($time instanceof \DateTimeInterface) {
            return $time->getTimestamp();
        }

        $timestamp = is_int($time) ? $time : (is_string($time) ? strtotime($time) : false);

        if (false === $timestamp || $timestamp < 0) {
            throw new InvalidArgumentException('Dates must be timestamps, DateTimeInterface objects or strings like "2027-01-31".');
        }

        return $timestamp;
    }

    /**
     * Middleware accepting only the webhooks signed with the secret shared with the sender, so nobody else
     * can call the endpoint: the answer is 401 when the signature is missing or wrong, and the route isn't invoked.
     *
     * The default scheme is the one of Standard Webhooks (also used by Svix and many services): the request has
     * the `webhook-id`, `webhook-timestamp` and `webhook-signature` headers, the signature is the Base64 HMAC-SHA256
     * of `id.timestamp.body` with the secret (`v1,signature`, more of them separated by spaces while the
     * secret is rotated). The timestamp must be close to the time of the server, so a request that was
     * intercepted can't be sent again later. The `webhook_id` attribute of the request is the identifier of the
     * event, to ignore the ones already processed.
     *
     * The `hmac` scheme verifies the signature of the raw body in a header, like the ones of GitHub
     * (`X-Hub-Signature-256: sha256=<hex>`) and of many other services.
     *
     * Options:
     *
     *   scheme     string  `standard` (default) or `hmac`
     *   tolerance  int     seconds of difference allowed for the timestamp, 300 (standard scheme)
     *   header     string  header with the signature, `X-Signature` (hmac scheme)
     *   prefix     string  what comes before the signature in the header, `sha256=` (hmac scheme)
     *   algorithm  string  hash algorithm, `sha256` (hmac scheme)
     *   encoding   string  `hex` (default) or `base64` signature (hmac scheme)
     *
     * @param string $secret  The shared secret: Base64, with the optional `whsec_` prefix, in the standard scheme; the key as it is in the hmac one
     * @param array  $options See above
     *
     * @return callable
     *
     * @throws InvalidArgumentException When the secret of the standard scheme isn't Base64
     */
    public function webhook(string $secret, array $options = [])
    {
        $options += ['scheme' => 'standard', 'tolerance' => 300, 'header' => 'X-Signature', 'prefix' => 'sha256=', 'algorithm' => 'sha256', 'encoding' => 'hex'];
        $key = 'hmac' === $options['scheme'] ? $secret : $this->webhookKey($secret);

        return function ($request, callable $next) use ($options, $key) {
            $body = $request->body();

            if ('hmac' === $options['scheme']) {
                $signature = hash_hmac($options['algorithm'], $body, $key, 'base64' === $options['encoding']);
                $signature = 'base64' === $options['encoding'] ? base64_encode($signature) : $signature;
                $header = (string) $request->header($options['header'], '');

                $valid = '' !== $header && hash_equals((string) $options['prefix'].$signature, $header);
            } else {
                $id = (string) $request->header('webhook-id', '');
                $timestamp = (string) $request->header('webhook-timestamp', '');
                $valid = false;

                if ('' !== $id && preg_match('/^[0-9]{1,15}$/', $timestamp) && abs(time() - (int) $timestamp) <= (int) $options['tolerance']) {
                    $expected = base64_encode(hash_hmac('sha256', $id.'.'.$timestamp.'.'.$body, $key, true));

                    // every signature is compared, so the time doesn't tell which one is valid
                    foreach (explode(' ', (string) $request->header('webhook-signature', '')) as $candidate) {
                        $parts = explode(',', trim($candidate), 2);
                        $valid = 2 === count($parts) && 'v1' === $parts[0] && hash_equals($expected, $parts[1]) || $valid;
                    }
                }

                if ($valid) {
                    $request->setAttribute('webhook_id', $id);
                }
            }

            return $valid ? $next() : $this->error(401, 'Unauthorized');
        };
    }

    /**
     * The headers of a webhook to send (Standard Webhooks): `webhook-id`, `webhook-timestamp` and `webhook-signature`.
     * They're the ones the `webhook()` middleware of another crystal application verifies, and they're useful in
     * the tests of the endpoints.
     *
     * Options: `id` (a random one), `timestamp` (now).
     *
     * @param string $secret  Base64 secret, with the optional `whsec_` prefix
     * @param string $body    The body of the request, exactly as it's sent
     * @param array  $options See above
     *
     * @return string[] Header name => value
     *
     * @throws InvalidArgumentException When the secret isn't Base64
     */
    public function signWebhook(string $secret, string $body, array $options = []): array
    {
        $id = (string) ($options['id'] ?? 'msg_'.bin2hex(random_bytes(12)));
        $timestamp = (string) ($options['timestamp'] ?? time());

        return [
            'webhook-id' => $id,
            'webhook-timestamp' => $timestamp,
            'webhook-signature' => 'v1,'.base64_encode(hash_hmac('sha256', $id.'.'.$timestamp.'.'.$body, $this->webhookKey($secret), true)),
        ];
    }

    /**
     * A new secret for the webhooks: `whsec_` and 32 random bytes in Base64.
     */
    public function webhookSecret(): string
    {
        return 'whsec_'.base64_encode(random_bytes(32));
    }

    /**
     * The key of a webhook secret.
     *
     * @throws InvalidArgumentException When the secret isn't Base64
     */
    private function webhookKey(string $secret): string
    {
        $key = 0 === strpos($secret, 'whsec_') ? substr($secret, 6) : $secret;
        $key = base64_decode($key, true);

        if (false === $key || '' === $key) {
            throw new InvalidArgumentException('The secret of the webhooks must be a Base64 string, like the ones of webhookSecret().');
        }

        return $key;
    }

    /**
     * Fetch Metadata resource isolation policy: same-origin, same-site and user initiated requests
     * are allowed, cross-site ones only when they're navigations (GET) that don't embed the page.
     *
     * @param object $request
     */
    private function isSameSiteRequest($request): bool
    {
        $site = strtolower((string) $request->header('Sec-Fetch-Site', ''));

        if ('' === $site || in_array($site, ['same-origin', 'same-site', 'none'], true)) {
            return true;
        }

        return 'GET' === strtoupper((string) $request->method())
            && 'navigate' === strtolower((string) $request->header('Sec-Fetch-Mode', ''))
            && !in_array(strtolower((string) $request->header('Sec-Fetch-Dest', '')), ['object', 'embed'], true);
    }

    /**
     * Policy as a string: directives as `name source source;`.
     *
     * @param array|string $directives
     */
    private function directives($directives): string
    {
        if (is_string($directives)) {
            return $directives;
        }

        $policy = [];

        foreach ($directives as $name => $sources) {
            $sources = array_filter((array) $sources, 'strlen');
            $policy[] = trim($name.' '.implode(' ', $sources));
        }

        return implode('; ', $policy);
    }

    /**
     * `Permissions-Policy` value: `feature=(origin origin)`, where `self` is the origin of the
     * page, `*` anyone and other origins are quoted.
     */
    private function permissions(array $features): string
    {
        $policy = [];

        foreach ($features as $feature => $origins) {
            $origins = array_map(function ($origin) {
                return in_array($origin, ['self', '*'], true) ? $origin : '"'.$origin.'"';
            }, (array) $origins);

            $policy[] = $feature.'=('.implode(' ', $origins).')';
        }

        return implode(', ', $policy);
    }

    /**
     * Response of the errors service, a plain one when it isn't enabled.
     *
     * @return object
     */
    private function error(int $status, string $message)
    {
        $errors = $this->deps['errors'] ?? null;

        return is_object($errors) && method_exists($errors, 'response')
            ? $errors->response($status)
            : $this->service('response')->setStatus($status)->setBody($message);
    }

    /**
     * Add a name to the `Vary` header of a response.
     *
     * @param object $response
     */
    private function vary($response, string $name)
    {
        $current = (string) $response->header('Vary');
        $names = '' === $current ? [] : array_map('trim', explode(',', $current));

        if (!in_array('*', $names, true) && !in_array(strtolower($name), array_map('strtolower', $names), true)) {
            $names[] = $name;
            $response->setHeader('Vary', implode(', ', $names));
        }
    }

    /**
     * Retrieve a service, it can be replaced at runtime.
     *
     * @return object
     */
    private function service(string $name)
    {
        $service = $this->deps[$name];

        return is_callable($service)
            ? call_user_func($service)
            : $service;
    }
};
