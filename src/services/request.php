<?php

/**
 * The current HTTP request.
 *
 * Values are read from the superglobals when requested, so changes made
 * to them (by the application or by other services) are always visible.
 */
$deps['request'] = new class ($deps) {
    /**
     * Dynamic set of dependencies, used to retrieve the validator service.
     *
     * @var array
     */
    private $deps;

    /**
     * Raw body, null when not read yet.
     *
     * @var string|null
     */
    private $body;

    /**
     * Named parameters of the current route.
     *
     * @var array
     */
    private $params = [];

    /**
     * Custom values, i.e. shared by middlewares.
     *
     * @var array
     */
    private $attributes = [];

    /**
     * Addresses (or CIDR ranges) of the proxies trusted for the X-Forwarded-For header.
     *
     * @var string[]
     */
    private $proxies = [];

    /**
     * @param array $deps Dynamic set of dependencies.
     */
    public function __construct(array &$deps = [])
    {
        $this->deps = &$deps;
    }

    /**
     * Request method, uppercase.
     */
    public function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    /**
     * Requested path, without the query string.
     */
    public function path(): string
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

        return is_string($path) ? $path : '/';
    }

    public function isSecure(): bool
    {
        return !empty($_SERVER['HTTPS']) && 'off' !== strtolower($_SERVER['HTTPS']);
    }

    /**
     * Client IP address, proxies headers aren't trusted.
     *
     * @return string|null
     */
    public function ip()
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;

        if (is_null($ip) || !$this->isTrustedProxy($ip)) {
            return $ip;
        }

        // the closest address not belonging to a trusted proxy, the first
        // ones can be sent by the client
        $forwarded = array_filter(array_map('trim', explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '')), 'strlen');

        while (!empty($forwarded)) {
            $address = array_pop($forwarded);

            if (false === filter_var($address, FILTER_VALIDATE_IP)) {
                break;
            }

            $ip = $address;

            if (!$this->isTrustedProxy($address)) {
                break;
            }
        }

        return $ip;
    }

    /**
     * Trust the X-Forwarded-For header sent by these proxies (like a load
     * balancer or Cloudflare), so `ip()` returns the address of the client.
     *
     * @param string[] $proxies Addresses or CIDR ranges, like "10.0.0.0/8"
     */
    public function setTrustedProxies(array $proxies)
    {
        $this->proxies = $proxies;
    }

    /**
     * Query string values, all of them without a key.
     */
    public function query($key = null, $default = null)
    {
        return is_null($key) ? $_GET : ($_GET[$key] ?? $default);
    }

    /**
     * Body values, from a form or from a JSON object, all of them without a key.
     *
     * @throws RuntimeException With status code 400, when the JSON body is malformed and the errors handling is enabled
     */
    public function input($key = null, $default = null)
    {
        $input = $_POST;

        if ($this->isJson()) {
            $input = $this->json();

            if (!is_array($input)) {
                $errors = $this->deps['errors'] ?? null;

                // without the errors handling malformed bodies are empty, like before it
                if (is_object($errors) && method_exists($errors, 'isEnabled') && $errors->isEnabled()) {
                    $this->checkJson();
                }

                $input = [];
            }
        }

        return is_null($key) ? $input : ($input[$key] ?? $default);
    }

    /**
     * Whether the query string or the body has a value.
     */
    public function has(string $key): bool
    {
        return array_key_exists($key, $this->values());
    }

    /**
     * Some values of the query string and of the body, the missing ones are skipped.
     *
     * @param string[] $keys
     */
    public function only(array $keys): array
    {
        return array_intersect_key($this->values(), array_flip($keys));
    }

    /**
     * Value of the query string or of the body as a string, the default
     * value when it's missing or it isn't a scalar (like `?email[]=...`).
     */
    public function string(string $key, string $default = ''): string
    {
        $value = $this->values()[$key] ?? null;

        return is_scalar($value) ? (string) $value : $default;
    }

    /**
     * Value of the query string or of the body as an integer, the default
     * value when it's missing or it isn't an integer.
     */
    public function integer(string $key, int $default = 0): int
    {
        $value = $this->values()[$key] ?? null;
        $value = is_scalar($value) ? filter_var($value, FILTER_VALIDATE_INT) : false;

        return false === $value ? $default : $value;
    }

    /**
     * Value of the query string or of the body as a boolean: "1", "true",
     * "on" and "yes" are true, "0", "false", "off", "no" and "" are false,
     * other values (and missing ones) are the default value.
     */
    public function boolean(string $key, bool $default = false): bool
    {
        $value = $this->values()[$key] ?? null;
        $value = is_scalar($value) ? filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) : null;

        return is_null($value) ? $default : $value;
    }

    /**
     * Validate the query string and body values (they take precedence), returning the validated fields.
     *
     * @param array $rules    Rules of each field, see the validator service
     * @param array $messages Custom messages, keys are "field.rule" or "rule"
     *
     * @throws RuntimeException With status code 422 and the `getErrors` method, when the data isn't valid,
     *                          with status code 400 when the JSON body is malformed
     */
    public function validate(array $rules, array $messages = []): array
    {
        $this->checkJson();

        $validator = $this->deps['validator'];
        $validator = is_callable($validator) ? call_user_func($validator) : $validator;

        $data = array_replace($this->query(), $this->input());

        // uploaded files are validated only when asked, with the `file` rule
        foreach ($rules as $field => $fieldRules) {
            if (is_array($fieldRules) && (in_array('file', $fieldRules, true) || isset($fieldRules['file'])) && !is_null($this->file((string) $field))) {
                $data[$field] = $this->file((string) $field);
            }
        }

        return $validator->validate($data, $rules, $messages);
    }

    /**
     * Whether the body is JSON, according to the Content-Type header.
     */
    public function isJson(): bool
    {
        return false !== stripos((string) $this->header('Content-Type', ''), 'json');
    }

    /**
     * Whether the body is JSON according to the Content-Type header, but it can't be decoded.
     * Empty bodies aren't malformed.
     */
    public function isMalformedJson(): bool
    {
        if (!$this->isJson() || '' === trim($this->body())) {
            return false;
        }

        json_decode($this->body());

        return JSON_ERROR_NONE !== json_last_error();
    }

    /**
     * Decoded JSON body, objects are decoded as arrays.
     */
    public function json()
    {
        return json_decode($this->body(), true);
    }

    /**
     * Raw body.
     */
    public function body(): string
    {
        if (is_null($this->body)) {
            $this->body = (string) file_get_contents('php://input');
        }

        return $this->body;
    }

    /**
     * Replace the raw body, i.e. in tests.
     */
    public function setBody(string $body)
    {
        $this->body = $body;
    }

    /**
     * Request header, names are case insensitive.
     */
    public function header(string $name, $default = null)
    {
        $key = strtoupper(str_replace('-', '_', $name));

        // these headers don't have the HTTP_ prefix
        if (in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true) && isset($_SERVER[$key])) {
            return $_SERVER[$key];
        }

        return $_SERVER['HTTP_'.$key] ?? $default;
    }

    /**
     * Identifier of the request, to find it in the logs: the `X-Request-Id` header of the client or
     * the proxy when it's valid (up to 128 letters, digits and `._~:@/+=-`), a new random one otherwise.
     * It's the same for the whole request.
     */
    public function id(): string
    {
        $id = $this->attribute('request_id');

        if (!is_string($id)) {
            $header = $this->header('X-Request-Id');
            $id = is_string($header) && preg_match('#^[A-Za-z0-9._~:@/+=-]{1,128}$#D', $header)
                ? $header
                : bin2hex(random_bytes(16));

            $this->setAttribute('request_id', $id);
        }

        return $id;
    }

    /**
     * The `traceparent` header of the request, a trace of the W3C Trace Context.
     *
     * @return array|null `version`, `trace_id`, `parent_id`, `flags` (hexadecimal strings) and `sampled` (bool), null when the header is missing or not valid
     */
    public function trace()
    {
        $header = $this->header('traceparent');

        if (
            !is_string($header)
            || !preg_match('/^([0-9a-f]{2})-([0-9a-f]{32})-([0-9a-f]{16})-([0-9a-f]{2})(-.*)?$/', trim($header), $match)
            || 'ff' === $match[1]
            // version 00 has exactly four fields
            || ('00' === $match[1] && isset($match[5]))
            // the ids can't be made of zeros only
            || preg_match('/^0+$/', $match[2])
            || preg_match('/^0+$/', $match[3])
        ) {
            return null;
        }

        return [
            'version' => $match[1],
            'trace_id' => $match[2],
            'parent_id' => $match[3],
            'flags' => $match[4],
            'sampled' => (bool) (hexdec($match[4]) & 1),
        ];
    }

    /**
     * The `traceparent` header to send to the other servers while handling this request, so their
     * logs and traces are linked to the ones of the request: the trace of the request (or a new one
     * when the client doesn't send it) with a new span, the same for the whole request.
     *
     * Use it with the client service: `['headers' => ['traceparent' => $request->traceparent()]]`.
     */
    public function traceparent(): string
    {
        $trace = $this->trace();

        if (is_null($this->attribute('span_id'))) {
            $this->setAttribute('span_id', bin2hex(random_bytes(8)));
        }

        if (is_null($trace) && is_null($this->attribute('trace_id'))) {
            $this->setAttribute('trace_id', bin2hex(random_bytes(16)));
        }

        return sprintf(
            '00-%s-%s-%s',
            is_null($trace) ? $this->attribute('trace_id') : $trace['trace_id'],
            $this->attribute('span_id'),
            is_null($trace) ? '00' : $trace['flags']
        );
    }

    /**
     * Choose the representation to send among the ones available, by the `Accept` header
     * (RFC 9110 §12.5.1): q-values and wildcard ranges (`text/*`, or any type) are supported, the most specific
     * range decides the preference for a type and the first of the available types wins a tie.
     *
     * The types can be written as short names: `json`, `html`, `xml`, `text` and `csv`.
     * Without the header every type is acceptable, so the first one is returned.
     *
     * The response depends on the header, send `Vary: Accept` (see `vary()` of the response).
     *
     * @param string[] $types Available media types, by preference
     *
     * @return string|null One of the types, null when none is acceptable
     */
    public function accepts(array $types)
    {
        $header = $this->header('Accept');

        if (!is_string($header) || '' === trim($header)) {
            return empty($types) ? null : reset($types);
        }

        $shortcuts = [
            'json' => 'application/json',
            'html' => 'text/html',
            'xml' => 'application/xml',
            'text' => 'text/plain',
            'csv' => 'text/csv',
        ];

        $ranges = [];

        foreach (explode(',', $header) as $item) {
            $parts = array_map('trim', explode(';', $item));
            $range = strtolower(array_shift($parts));

            if (!preg_match('#^(\*|[^/\s*]+)/(\*|[^/\s*]+)$#', $range)) {
                continue;
            }

            $ranges[$range] = $this->quality($parts);
        }

        $best = null;
        $bestQuality = 0.0;

        foreach ($types as $type) {
            $media = strtolower($shortcuts[strtolower($type)] ?? $type);
            list($main) = explode('/', $media.'/');

            // the most specific range that matches decides
            foreach ([$media, $main.'/*', '*/*'] as $range) {
                if (isset($ranges[$range])) {
                    if ($ranges[$range] > $bestQuality) {
                        $best = $type;
                        $bestQuality = $ranges[$range];
                    }

                    break;
                }
            }
        }

        return $best;
    }

    /**
     * Choose the language to use among the available ones, by the `Accept-Language` header
     * (RFC 9110 §12.5.4): q-values and `*` are supported, a range matches the languages starting
     * with it (`en` matches `en-US`) and the other way round (`en-US` falls back to `en`), the
     * most specific range decides and the first of the available languages wins a tie.
     *
     * The response depends on the header, send `Vary: Accept-Language`.
     *
     * @param string[]    $languages Available languages, like `en` or `pt-BR`, by preference
     * @param string|null $default   Returned when none is acceptable, the first language when not set
     *
     * @return string|null
     */
    public function language(array $languages, $default = null)
    {
        $default = is_null($default) && !empty($languages) ? reset($languages) : $default;
        $header = $this->header('Accept-Language');

        if (!is_string($header) || '' === trim($header)) {
            return $default;
        }

        $ranges = [];

        foreach (explode(',', $header) as $item) {
            $parts = array_map('trim', explode(';', $item));
            $range = strtolower(array_shift($parts));

            if ('' !== $range) {
                $ranges[$range] = $this->quality($parts);
            }
        }

        $best = null;
        $bestQuality = 0.0;

        foreach ($languages as $language) {
            $tag = strtolower(str_replace('_', '-', $language));
            $quality = null;
            $length = -1;

            foreach ($ranges as $range => $q) {
                if ('*' === $range) {
                    $matches = 0;
                } elseif ($range === $tag || str_starts_with($tag, $range.'-')) {
                    $matches = strlen($range) + 1;
                } elseif (str_starts_with($range, $tag.'-')) {
                    // the client asks for a variant of the language: it's better than nothing
                    $matches = strlen($tag);
                } else {
                    continue;
                }

                // the most specific range decides
                if ($matches > $length) {
                    $length = $matches;
                    $quality = $q;
                }
            }

            if (!is_null($quality) && $quality > $bestQuality) {
                $best = $language;
                $bestQuality = $quality;
            }
        }

        return is_null($best) ? $default : $best;
    }

    /**
     * Value of the `q` parameter in the parameters of a header item, 1 when missing.
     *
     * @param string[] $parameters
     */
    private function quality(array $parameters): float
    {
        foreach ($parameters as $parameter) {
            if (preg_match('/^q\s*=\s*([0-9.]+)$/i', $parameter, $match)) {
                return max(0.0, min(1.0, (float) $match[1]));
            }
        }

        return 1.0;
    }

    public function cookie(string $name, $default = null)
    {
        return $_COOKIE[$name] ?? $default;
    }

    /**
     * Uploaded file, as described in $_FILES.
     *
     * @return array|null
     */
    public function file(string $name)
    {
        return $_FILES[$name] ?? null;
    }

    /**
     * Named parameter of the current route.
     */
    public function param(string $name, $default = null)
    {
        return $this->params[$name] ?? $default;
    }

    /**
     * Named parameters of the current route.
     */
    public function params(): array
    {
        return $this->params;
    }

    /**
     * Set by the router before invoking each route callback.
     */
    public function setParams(array $params)
    {
        $this->params = $params;
    }

    public function attribute(string $name, $default = null)
    {
        return array_key_exists($name, $this->attributes) ? $this->attributes[$name] : $default;
    }

    public function setAttribute(string $name, $value)
    {
        $this->attributes[$name] = $value;
    }

    /**
     * Values of the query string and of the body, which take precedence.
     */
    private function values(): array
    {
        return array_replace($this->query(), $this->input());
    }

    /**
     * Whether an address belongs to the trusted proxies.
     */
    private function isTrustedProxy(string $ip): bool
    {
        if (false === filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }

        $address = inet_pton($ip);

        foreach ($this->proxies as $proxy) {
            $parts = explode('/', $proxy, 2);
            $network = false === filter_var($parts[0], FILTER_VALIDATE_IP) ? '' : inet_pton($parts[0]);

            if (strlen($network) !== strlen($address)) {
                continue;
            }

            $bits = isset($parts[1]) ? (int) $parts[1] : 8 * strlen($address);

            if ($bits < 0 || $bits > 8 * strlen($address)) {
                continue;
            }

            // whole bytes of the prefix, then the bits of the next byte
            $bytes = intdiv($bits, 8);
            $mask = (0xff << (8 - $bits % 8)) & 0xff;

            if (substr($address, 0, $bytes) !== substr($network, 0, $bytes)) {
                continue;
            }

            if (0 === $bits % 8 || (ord($address[$bytes]) & $mask) === (ord($network[$bytes]) & $mask)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Stop the request with a 400 response when the JSON body is malformed.
     *
     * @throws RuntimeException With status code 400
     */
    private function checkJson()
    {
        if (!$this->isMalformedJson()) {
            return;
        }

        $message = 'Malformed JSON body: '.json_last_error_msg().'.';
        $errors = $this->deps['errors'] ?? null;
        $errors = is_callable($errors) ? call_user_func($errors) : $errors;

        if (is_object($errors) && method_exists($errors, 'abort')) {
            $errors->abort(400, $message);
        }

        throw new UnexpectedValueException($message);
    }
};
