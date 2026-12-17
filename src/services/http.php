<?php

/**
 * Middlewares for the HTTP side of an application: maintenance mode,
 * gzip compression and HTTP caching.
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
