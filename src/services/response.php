<?php

/**
 * HTTP responses, `$mf('response')` returns a new response each time.
 *
 * Status, headers and cookies are sent only by `send`, so they can be
 * changed at any time. Route callbacks can return a response, it's sent
 * by the router.
 *
 * The `json_flags` setting contains the default flags of `json_encode()`.
 */
$deps['response'] = function () use (&$deps) {
    return new class ($deps) {
        /**
         * Dynamic set of dependencies, used to retrieve the settings.
         *
         * @var array
         */
        private $deps;

        /**
         * @var int
         */
        private $status = 200;

        /**
         * Entity tag, true when it's the hash of the body.
         *
         * @var string|bool|null
         */
        private $etag;

        /**
         * Whether the entity tag is weak.
         *
         * @var bool
         */
        private $weak = false;

        /**
         * Modification time (Unix timestamp), see `setLastModified()`.
         *
         * @var int|null
         */
        private $lastModified;

        /**
         * Headers, lowercase name => [name, value].
         *
         * @var array
         */
        private $headers = [];

        /**
         * Cookies, name => [value, options].
         *
         * @var array
         */
        private $cookies = [];

        /**
         * @var string
         */
        private $body = '';

        /**
         * Path of the file sent instead of the body, see `file()`.
         *
         * @var string|null
         */
        private $file;

        /**
         * Whether the file supports range requests, see `acceptRanges()`.
         *
         * @var bool
         */
        private $ranges = false;

        /**
         * First and last byte of the part of the file to send, null for the whole file.
         *
         * @var int[]|null
         */
        private $part;

        /**
         * @param array $deps Dynamic set of dependencies.
         */
        public function __construct(array &$deps = [])
        {
            $this->deps = &$deps;
        }

        public function status(): int
        {
            return $this->status;
        }

        public function setStatus(int $status)
        {
            $this->status = $status;

            return $this;
        }

        /**
         * Response header, names are case insensitive.
         *
         * @return string|null
         */
        public function header(string $name)
        {
            $key = strtolower($name);

            return isset($this->headers[$key]) ? $this->headers[$key][1] : null;
        }

        /**
         * All the headers, name => value.
         */
        public function headers(): array
        {
            return array_column($this->headers, 1, 0);
        }

        public function setHeader(string $name, string $value)
        {
            $this->headers[strtolower($name)] = [$name, $value];

            return $this;
        }

        /**
         * Add names to the `Vary` header: the response depends on those request headers (i.e. `Accept`
         * and `Accept-Language` after the negotiation), so the caches keep the versions apart.
         *
         * @param string ...$names Request header names
         */
        public function vary(string ...$names)
        {
            $current = (string) $this->header('Vary');
            $list = '' === $current ? [] : array_map('trim', explode(',', $current));

            foreach ($names as $name) {
                if (!in_array('*', $list, true) && !in_array(strtolower($name), array_map('strtolower', $list), true)) {
                    $list[] = $name;
                }
            }

            return empty($list) ? $this : $this->setHeader('Vary', implode(', ', $list));
        }

        public function removeHeader(string $name)
        {
            unset($this->headers[strtolower($name)]);

            return $this;
        }

        /**
         * Add a cookie, options are the ones of setcookie().
         *
         * By default cookies are `httponly`, `samesite=Lax`, `secure` on HTTPS
         * and valid for the whole domain.
         *
         * More options:
         *
         *   prefix       `host` names the cookie `__Host-name`, `secure` names it `__Secure-name` (RFC 6265bis):
         *                the browsers refuse them unless they're sent over HTTPS, the `__Host-` ones can't be
         *                set by subdomains or for other paths either, so the options `secure`, `path` and
         *                `domain` are set as they require
         *   partitioned  a CHIPS cookie, stored separately for each top-level site (third party contexts, like an
         *                embedded widget): it's `secure`, and `samesite=None` unless it's set
         *
         * The name of a prefixed cookie is the one with the prefix, use it to read the cookie and to forget it.
         *
         * @link https://www.php.net/manual/en/function.setcookie.php
         *
         * @throws InvalidArgumentException When the name, the path or the domain of a partitioned cookie can't be in the header
         */
        public function cookie(string $name, string $value, array $options = [])
        {
            $prefix = $options['prefix'] ?? null;
            unset($options['prefix']);

            if ('host' === $prefix || 'secure' === $prefix) {
                $name = ('host' === $prefix ? '__Host-' : '__Secure-').$name;
                $options = array_merge($options, ['secure' => true] + ('host' === $prefix ? ['path' => '/', 'domain' => ''] : []));
            }

            if (!empty($options['partitioned'])) {
                $options = array_merge(['samesite' => 'None'], $options, ['secure' => true, 'partitioned' => true]);
            }

            $this->cookies[$name] = [$value, $options + [
                'expires' => 0,
                'path' => '/',
                'domain' => '',
                'secure' => !empty($_SERVER['HTTPS']) && 'off' !== strtolower($_SERVER['HTTPS']),
                'httponly' => true,
                'samesite' => 'Lax',
            ]];

            if (!empty($options['partitioned'])) {
                // the header of these cookies is built here: validate what goes in it
                $this->cookieHeader($name);
            }

            return $this;
        }

        /**
         * The `Set-Cookie` header of a cookie, like `send()` sends it.
         *
         * @return string|null Null when there's no cookie with that name
         *
         * @throws InvalidArgumentException When the name, the path or the domain can't be in the header
         */
        public function cookieHeader(string $name)
        {
            if (!isset($this->cookies[$name])) {
                return null;
            }

            list($value, $options) = $this->cookies[$name];

            if (!preg_match("/^[!#$%&'*+.^_`|~0-9A-Za-z-]+\$/", $name)) {
                throw new InvalidArgumentException('Invalid cookie name: '.$name);
            }

            foreach (['path', 'domain'] as $option) {
                if (preg_match('/[;\x00-\x20\x7f]/', (string) $options[$option])) {
                    throw new InvalidArgumentException('Invalid cookie '.$option.': '.$options[$option]);
                }
            }

            $expires = (int) $options['expires'];
            $header = $name.'='.('' === $value ? 'deleted' : urlencode($value));

            if ('' === $value && $expires <= 0) {
                $expires = 1;
            }

            if ($expires > 0) {
                $header .= '; Expires='.gmdate('D, d M Y H:i:s', $expires).' GMT; Max-Age='.max(0, $expires - time());
            }

            if ('' !== (string) $options['path']) {
                $header .= '; Path='.$options['path'];
            }

            if ('' !== (string) $options['domain']) {
                $header .= '; Domain='.$options['domain'];
            }

            $header .= !empty($options['secure']) ? '; Secure' : '';
            $header .= !empty($options['httponly']) ? '; HttpOnly' : '';
            $header .= !empty($options['samesite']) ? '; SameSite='.ucfirst(strtolower($options['samesite'])) : '';
            $header .= !empty($options['partitioned']) ? '; Partitioned' : '';

            return $header;
        }

        /**
         * Remove a cookie from the client.
         */
        public function forgetCookie(string $name, array $options = [])
        {
            return $this->cookie($name, '', ['expires' => time() - 3600] + $options);
        }

        /**
         * Cookies, name => [value, options].
         */
        public function cookies(): array
        {
            return $this->cookies;
        }

        public function body(): string
        {
            return $this->body;
        }

        public function setBody(string $body)
        {
            $this->body = $body;
            $this->file = null;

            return $this;
        }

        /**
         * Append content to the body.
         */
        public function write(string $content)
        {
            $this->body .= $content;
            $this->file = null;

            return $this;
        }

        /**
         * JSON body, with the Content-Type header.
         *
         * @param mixed    $data   Data to encode
         * @param int|null $status Status code, unchanged when null
         * @param int|null $flags  Flags of json_encode(), the `json_flags` setting (or 0) when null
         *
         * @link https://www.php.net/manual/en/json.constants.php
         */
        public function json($data, $status = null, $flags = null)
        {
            assert(is_null($status) || is_int($status));
            assert(is_null($flags) || is_int($flags));

            if (is_null($flags)) {
                $flags = is_int($this->deps['json_flags'] ?? null) ? $this->deps['json_flags'] : 0;
            }

            $json = json_encode($data, $flags);

            if (false === $json) {
                throw new InvalidArgumentException('Unable to encode the JSON body: '.json_last_error_msg());
            }

            if (!is_null($status)) {
                $this->status = $status;
            }

            $this->setHeader('Content-Type', 'application/json');

            return $this->setBody($json);
        }

        /**
         * 201 response, with the `Location` header of the created resource and its JSON representation.
         *
         * @param mixed  $data     Data to encode, the body is empty when null
         * @param string $location URL of the created resource
         */
        public function created($data = null, string $location = '')
        {
            if ('' !== $location) {
                $this->setHeader('Location', $location);
            }

            return is_null($data) ? $this->setStatus(201) : $this->json($data, 201);
        }

        /**
         * 202 response, the request will be processed later.
         *
         * @param mixed $data Data to encode, the body is empty when null
         */
        public function accepted($data = null)
        {
            return is_null($data) ? $this->setStatus(202) : $this->json($data, 202);
        }

        /**
         * 204 response, without body.
         */
        public function noContent()
        {
            $this->removeHeader('Content-Type');

            return $this->setStatus(204)->setBody('');
        }

        /**
         * Set the entity tag (`ETag` header), GET and HEAD requests with a matching
         * `If-None-Match` header receive a 304 response without body.
         *
         * @param string|null $etag Entity tag without quotes, the hash of the body when it's sent when null
         * @param bool        $weak Whether the tag is weak (`W/` prefix)
         */
        public function setEtag($etag = null, bool $weak = false)
        {
            assert(is_null($etag) || is_string($etag));

            $this->etag = is_null($etag) ? true : $etag;
            $this->weak = $weak;

            return $this;
        }

        /**
         * Entity tag, as sent in the `ETag` header, null when not set.
         *
         * @return string|null
         */
        public function etag()
        {
            if (is_null($this->etag)) {
                return null;
            }

            if (true === $this->etag) {
                if (!is_null($this->file)) {
                    clearstatcache(true, $this->file);
                }

                // files aren't read: their path, size and modification time identify them
                $etag = is_null($this->file)
                    ? sha1($this->body)
                    : sha1($this->file.filesize($this->file).filemtime($this->file));
            } else {
                $etag = $this->etag;
            }

            return ($this->weak ? 'W/' : '').'"'.str_replace('"', '', $etag).'"';
        }

        /**
         * Set the modification time of the resource (`Last-Modified` header), GET and HEAD requests
         * with a `If-Modified-Since` header that isn't older receive a 304 response without body,
         * when they don't send `If-None-Match`.
         *
         * @param int|string|\DateTimeInterface|null $time Timestamp, date, or null for the modification time of the file set by `file()`
         *
         * @throws InvalidArgumentException When the date isn't valid, or there's no file
         */
        public function setLastModified($time = null)
        {
            if (is_null($time)) {
                if (is_null($this->file)) {
                    throw new InvalidArgumentException('Pass a time or send a file with file() first.');
                }

                clearstatcache(true, $this->file);
                $time = filemtime($this->file);
            } elseif ($time instanceof \DateTimeInterface) {
                $time = $time->getTimestamp();
            } elseif (is_string($time)) {
                $time = strtotime($time);
            }

            if (!is_int($time) || $time < 0) {
                throw new InvalidArgumentException('The modification time must be a timestamp, a date or a DateTimeInterface.');
            }

            $this->lastModified = $time;

            return $this->setHeader('Last-Modified', gmdate('D, d M Y H:i:s', $time).' GMT');
        }

        /**
         * Modification time as a timestamp, null when not set.
         *
         * @return int|null
         */
        public function lastModified()
        {
            return $this->lastModified;
        }

        /**
         * Whether the client already has this response: the status is 2xx, the request
         * is GET or HEAD and its `If-None-Match` header matches the entity tag (weak comparison),
         * or, without that header, the resource wasn't modified after `If-Modified-Since`.
         */
        public function isNotModified(): bool
        {
            if ($this->status < 200 || $this->status > 299 || !$this->isSafeMethod()) {
                return false;
            }

            $header = $_SERVER['HTTP_IF_NONE_MATCH'] ?? null;

            if (!is_null($header)) {
                return $this->matches($header, true);
            }

            $since = $this->date($_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? null);

            return !is_null($since) && !is_null($this->lastModified) && $this->lastModified <= $since;
        }

        /**
         * Whether the preconditions of the request failed, so the callback must answer 412
         * instead of changing the resource: `If-Match` doesn't match the entity tag (strong
         * comparison), `If-Unmodified-Since` is older than the modification time, or `If-None-Match`
         * matches on a method that isn't GET or HEAD (`*` fails when an entity tag is set, so set it
         * only for resources that exist and a `If-None-Match: *` request creates only new ones).
         *
         * Set the entity tag or the modification time of the current resource before calling it.
         */
        public function isPreconditionFailed(): bool
        {
            $header = $_SERVER['HTTP_IF_MATCH'] ?? null;

            if (!is_null($header)) {
                return '*' !== trim($header) && !$this->matches($header, false);
            }

            $since = $this->date($_SERVER['HTTP_IF_UNMODIFIED_SINCE'] ?? null);

            if (!is_null($since) && !is_null($this->lastModified)) {
                return $this->lastModified > $since;
            }

            $header = $_SERVER['HTTP_IF_NONE_MATCH'] ?? null;

            return !is_null($header) && !$this->isSafeMethod() && $this->matches($header, true);
        }

        /**
         * Whether the method of the request is GET or HEAD.
         */
        private function isSafeMethod(): bool
        {
            return in_array(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), ['GET', 'HEAD'], true);
        }

        /**
         * Timestamp of a date header, null when it's missing or not valid (it must be ignored).
         *
         * @param string|null $header
         *
         * @return int|null
         */
        private function date($header)
        {
            $time = is_string($header) ? strtotime($header) : false;

            return false === $time ? null : $time;
        }

        /**
         * Whether the entity tag of the response is in the list of a `If-Match` or `If-None-Match` header.
         *
         * @param string $header Header value, a list of entity tags or `*`
         * @param bool   $weak   Whether the weak comparison is used, weak tags never match the strong one
         */
        private function matches(string $header, bool $weak): bool
        {
            $etag = $this->etag();

            if (is_null($etag)) {
                return false;
            }

            if ('*' === trim($header)) {
                return true;
            }

            $strip = function ($tag) use ($weak) {
                $tag = trim($tag);

                return $weak && str_starts_with($tag, 'W/') ? substr($tag, 2) : $tag;
            };

            return !(!$weak && str_starts_with($etag, 'W/')) && in_array($strip($etag), array_map($strip, explode(',', $header)), true);
        }

        /**
         * Send a file, shown by the browser when it can.
         *
         * The file is streamed by `send()`, not loaded in memory. It replaces the body,
         * `Content-Type` and `Content-Length` headers are set (unless already set) and
         * `setEtag()` works with files too.
         *
         * @param string $path Path of a readable file
         * @param string $type Media type, detected from the content when empty
         *
         * @throws InvalidArgumentException When the file isn't readable
         */
        public function file(string $path, string $type = '')
        {
            if (!is_file($path) || !is_readable($path)) {
                throw new InvalidArgumentException('Unable to read the file: '.$path);
            }

            if ('' === $type) {
                $type = function_exists('mime_content_type') ? (string) @mime_content_type($path) : '';
            }

            clearstatcache(true, $path);

            $this->file = $path;
            $this->body = '';

            if (is_null($this->header('Content-Type'))) {
                $this->setHeader('Content-Type', '' !== $type ? $type : 'application/octet-stream');
            }

            return $this->setHeader('Content-Length', (string) filesize($path));
        }

        /**
         * Let the clients download the file in parts (`Range` requests, RFC 9110 §14): resumed
         * downloads, and audio and video that can be sought.
         *
         * `Accept-Ranges: bytes` is sent and a request for a single range receives a 206 response
         * (`Content-Range`) with that part of the file, or a 416 when the range is outside of the file.
         * Other requests (multiple ranges, other units, a `If-Range` that doesn't match the entity tag or
         * the modification time) receive the whole file, and the range is ignored for HEAD requests and
         * when the client already has the file (304).
         *
         * @param bool $accept Whether to accept the ranges
         */
        public function acceptRanges(bool $accept = true)
        {
            $this->ranges = $accept;

            return $accept ? $this->setHeader('Accept-Ranges', 'bytes') : $this->removeHeader('Accept-Ranges');
        }

        /**
         * Part of the file requested by the client, set up by `send()` with `acceptRanges()`.
         *
         * @return int[]|null|false First and last byte, null when the whole file is sent, false when the range is not satisfiable
         */
        public function range()
        {
            $header = $_SERVER['HTTP_RANGE'] ?? null;

            if (
                !$this->ranges
                || is_null($this->file)
                || 200 !== $this->status
                || 'GET' !== strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET')
                || !is_string($header)
                || !preg_match('/^\s*bytes\s*=\s*(\d*)\s*-\s*(\d*)\s*$/i', $header, $match)
                || ('' === $match[1] && '' === $match[2])
                || !$this->ifRangeMatches()
            ) {
                return null;
            }

            clearstatcache(true, $this->file);
            $size = filesize($this->file);

            if ('' === $match[1]) {
                // the last bytes of the file
                if ((int) $match[2] < 1 || $size < 1) {
                    return false;
                }

                return [max(0, $size - (int) $match[2]), $size - 1];
            }

            $start = (int) $match[1];
            $end = '' === $match[2] ? $size - 1 : min((int) $match[2], $size - 1);

            if ($start >= $size) {
                return false;
            }

            // a last byte before the first one isn't a range, it's ignored
            return $end < $start ? null : [$start, $end];
        }

        /**
         * Whether the `If-Range` header is missing or its entity tag (strong comparison) or date
         * is the one of the response: the client has an older version of the file otherwise, and needs all of it.
         */
        private function ifRangeMatches(): bool
        {
            $header = trim((string) ($_SERVER['HTTP_IF_RANGE'] ?? ''));

            if ('' === $header) {
                return true;
            }

            if ('"' === $header[0]) {
                $etag = $this->etag();

                return !is_null($etag) && $etag === $header;
            }

            $time = $this->date($header);

            return !is_null($time) && !is_null($this->lastModified) && $time === $this->lastModified;
        }

        /**
         * Read the range of the request and change the headers of the response.
         */
        private function prepareRange()
        {
            $range = $this->range();

            if (is_null($range)) {
                return;
            }

            $size = filesize($this->file);

            if (false === $range) {
                $this->status = 416;
                $this->file = null;
                $this->removeHeader('Content-Type')->removeHeader('Content-Length')->setHeader('Content-Range', 'bytes */'.$size);

                return;
            }

            $this->status = 206;
            $this->part = $range;
            $this->setHeader('Content-Range', sprintf('bytes %d-%d/%d', $range[0], $range[1], $size))
                ->setHeader('Content-Length', (string) ($range[1] - $range[0] + 1));
        }

        /**
         * Send the bytes of the file between the ones of `$part`.
         */
        private function streamPart()
        {
            $handle = fopen($this->file, 'rb');

            if (false === $handle) {
                return;
            }

            fseek($handle, $this->part[0]);
            $left = $this->part[1] - $this->part[0] + 1;

            while ($left > 0 && !feof($handle)) {
                $chunk = fread($handle, min(8192, $left));

                if (false === $chunk || '' === $chunk) {
                    break;
                }

                echo $chunk;
                $left -= strlen($chunk);
            }

            fclose($handle);
        }

        /**
         * Send a file as an attachment: the browser saves it with the given name.
         *
         * @param string $path Path of a readable file
         * @param string $name Name of the saved file, the one of the file when empty
         * @param string $type Media type, detected from the content when empty
         *
         * @throws InvalidArgumentException When the file isn't readable
         */
        public function download(string $path, string $name = '', string $type = '')
        {
            $this->file($path, $type);

            // control characters and quotes can't be part of the header
            $name = trim(preg_replace('/[\x00-\x1f\x7f"\\\\\/]+/', '_', '' !== $name ? $name : basename($path)));
            $ascii = preg_replace('/[^\x20-\x7e]/', '_', $name);

            return $this->setHeader(
                'Content-Disposition',
                'attachment; filename="'.$ascii.'"; filename*=UTF-8\'\''.rawurlencode($name)
            );
        }

        /**
         * Redirect to another URL.
         */
        public function redirect(string $url, int $status = 302)
        {
            $this->status = $status;

            return $this->setHeader('Location', $url);
        }

        /**
         * Send status, headers, cookies and body.
         */
        public function send()
        {
            if (!is_null($this->etag) || !is_null($this->lastModified)) {
                $notModified = $this->isNotModified();

                if (!is_null($this->etag)) {
                    $this->setHeader('ETag', $this->etag());
                }

                if ($notModified) {
                    // headers describing the body aren't sent
                    $this->status = 304;
                    $this->body = '';
                    $this->file = null;
                    $this->removeHeader('Content-Type')->removeHeader('Content-Length');
                }
            }

            if (!is_null($this->file) && $this->ranges) {
                $this->prepareRange();
            }

            http_response_code($this->status);

            foreach ($this->headers as $header) {
                header($header[0].': '.$header[1]);
            }

            foreach ($this->cookies as $name => $cookie) {
                list($value, $options) = $cookie;

                if (!empty($options['partitioned'])) {
                    // setcookie() doesn't support it before PHP 8.5
                    header('Set-Cookie: '.$this->cookieHeader($name), false);

                    continue;
                }

                unset($options['partitioned']);

                if (PHP_VERSION_ID >= 70300) {
                    setcookie($name, $value, $options);
                } else {
                    // samesite isn't supported before PHP 7.3
                    setcookie($name, $value, $options['expires'], $options['path'], $options['domain'], $options['secure'], $options['httponly']);
                }
            }

            if (is_null($this->file)) {
                echo $this->body;
            } elseif ('HEAD' !== strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET')) {
                if (is_null($this->part)) {
                    readfile($this->file);
                } else {
                    $this->streamPart();
                }
            }
        }
    };
};
