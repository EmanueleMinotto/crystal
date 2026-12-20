<?php

/**
 * Rate limiting, the hits are counted in fixed windows using the cache service.
 *
 * With the cache drivers that can increment a counter (APCu, array, filename, memcached and redis, see `canIncrement()`)
 * concurrent requests don't lose hits. With the others (database, chain, custom drivers) counters are read and written
 * without locks, so the limits are approximate.
 */
$deps['limiter'] = new class ($deps) {
    /**
     * Dynamic set of dependencies, used to retrieve the cache, request, response and errors services.
     *
     * @var array
     */
    private $deps;

    /**
     * @param array $deps Dynamic set of dependencies.
     */
    public function __construct(array &$deps = [])
    {
        $this->deps = &$deps;
    }

    /**
     * Count a hit when the limit isn't reached.
     *
     * @param string $key     Identifier of the counter, i.e. an IP address or a user id
     * @param int    $max     Hits allowed in the window
     * @param int    $seconds Duration of the window
     *
     * @return bool Whether the hit is allowed
     */
    public function attempt(string $key, int $max, int $seconds): bool
    {
        if ($this->atomic()) {
            // the hit is counted first and given back when over the limit: two requests can't take the last one
            if ($this->hit($key, $seconds) > $max) {
                $this->service('cache')->increment($this->cacheKey($key).'.count', max(1, $seconds), -1);

                return false;
            }

            return true;
        }

        if ($this->tooManyAttempts($key, $max)) {
            return false;
        }

        $this->hit($key, $seconds);

        return true;
    }

    /**
     * Count a hit, the window starts with the first one.
     *
     * @return int Hits in the current window
     */
    public function hit(string $key, int $seconds): int
    {
        if ($this->atomic()) {
            $cache = $this->service('cache');
            $window = max(1, $seconds);
            $count = $cache->increment($this->cacheKey($key).'.count', $window);

            // the driver can keep the counter of the previous window for a moment after its end
            if ($count > 1 && is_int($reset = $cache->get($this->cacheKey($key).'.reset')) && $reset <= time()) {
                $cache->delete($this->cacheKey($key).'.count');
                $count = $cache->increment($this->cacheKey($key).'.count', $window);
            }

            if (is_int($count)) {
                // the first hit of the window says when it ends
                if (1 === $count) {
                    $cache->set($this->cacheKey($key).'.reset', time() + $window, $window);
                }

                return $count;
            }
        }

        $hits = $this->read($key);

        if (is_null($hits)) {
            $hits = [
                'count' => 0,
                'reset' => time() + max(1, $seconds),
            ];
        }

        ++$hits['count'];
        $this->service('cache')->set($this->cacheKey($key), $hits, max(1, $hits['reset'] - time()));

        return $hits['count'];
    }

    /**
     * Hits in the current window.
     */
    public function hits(string $key): int
    {
        $hits = $this->read($key);

        return is_null($hits) ? 0 : $hits['count'];
    }

    public function tooManyAttempts(string $key, int $max): bool
    {
        return $this->hits($key) >= $max;
    }

    /**
     * Hits still allowed in the current window.
     */
    public function remaining(string $key, int $max): int
    {
        return max(0, $max - $this->hits($key));
    }

    /**
     * Seconds before the current window ends, 0 when there are no hits.
     */
    public function availableIn(string $key): int
    {
        $hits = $this->read($key);

        return is_null($hits) ? 0 : max(0, $hits['reset'] - time());
    }

    /**
     * Reset the hits.
     */
    public function clear(string $key)
    {
        $cache = $this->service('cache');

        foreach (['', '.count', '.reset'] as $suffix) {
            $cache->delete($this->cacheKey($key).$suffix);
        }
    }

    /**
     * Middleware limiting the requests, a 429 response is returned when the limit is reached.
     *
     * Counters are shared by the routes using the same key: by default the
     * IP address, the callback receives the request and returns the key.
     *
     * The `X-RateLimit-Limit` and `X-RateLimit-Remaining` headers are sent; the `headers` option
     * chooses them: `legacy` for the ones above (default) and `standard` for the `RateLimit` and
     * `RateLimit-Policy` fields of the IETF draft "RateLimit header fields for HTTP"
     * (`"name";a=available;w=seconds` and `"name";q=quota;w=window`). The `name` option is the
     * identifier of the policy in the standard fields (default `default`).
     *
     * @param int           $max     Requests allowed in the window
     * @param int           $seconds Duration of the window
     * @param callable|null $key     Callback returning the key of the request
     * @param array         $options `headers` (list of `legacy` and `standard`) and `name`
     *
     * @return callable
     */
    public function middleware(int $max = 60, int $seconds = 60, $key = null, array $options = [])
    {
        $formats = array_map('strtolower', (array) ($options['headers'] ?? ['legacy']));
        $name = (string) ($options['name'] ?? 'default');

        return function ($request, callable $next) use ($max, $seconds, $key, $formats, $name) {
            $key = is_null($key) ? (string) $request->ip() : (string) call_user_func($key, $request);

            if (!$this->attempt($key, $max, $seconds)) {
                $retry = max(1, $this->availableIn($key));
                $errors = $this->deps['errors'] ?? null;

                if (is_object($errors) && method_exists($errors, 'response')) {
                    $response = $errors->response(429);
                } else {
                    $response = $this->service('response')->setStatus(429)->setBody('Too Many Requests');
                }

                return $this->headers($response->setHeader('Retry-After', (string) $retry), $formats, $name, $max, $seconds, 0, $retry);
            }

            return $this->headers($next(), $formats, $name, $max, $seconds, $this->remaining($key, $max), $this->availableIn($key));
        };
    }

    /**
     * Rate limit headers of a response.
     *
     * @param object   $response
     * @param string[] $formats   `legacy` and `standard`
     * @param string   $name      Identifier of the policy
     * @param int      $max       Requests allowed in the window
     * @param int      $seconds   Duration of the window
     * @param int      $remaining Requests still allowed
     * @param int      $reset     Seconds before the window ends
     *
     * @return object
     */
    private function headers($response, array $formats, string $name, int $max, int $seconds, int $remaining, int $reset)
    {
        if (in_array('legacy', $formats, true)) {
            $response
                ->setHeader('X-RateLimit-Limit', (string) $max)
                ->setHeader('X-RateLimit-Remaining', (string) $remaining);
        }

        if (in_array('standard', $formats, true)) {
            $policy = '"'.addcslashes($name, '"\\').'"';

            $response
                ->setHeader('RateLimit-Policy', sprintf('%s;q=%d;w=%d', $policy, $max, max(1, $seconds)))
                ->setHeader('RateLimit', sprintf('%s;a=%d;w=%d', $policy, $remaining, $reset));
        }

        return $response;
    }

    /**
     * Hits of the current window, null when it has ended.
     *
     * @return array|null
     */
    private function read(string $key)
    {
        if ($this->atomic()) {
            $cache = $this->service('cache');
            $count = $cache->get($this->cacheKey($key).'.count');
            $reset = $cache->get($this->cacheKey($key).'.reset');

            if (!is_int($count)) {
                return null;
            }

            // the reset time is written just after the first hit
            $reset = is_int($reset) ? $reset : time() + 1;

            return $reset > time() ? ['count' => max(0, $count), 'reset' => $reset] : null;
        }

        $hits = $this->service('cache')->get($this->cacheKey($key));

        return is_array($hits) && $hits['reset'] > time() ? $hits : null;
    }

    /**
     * Whether the cache driver counts without losing hits.
     */
    private function atomic(): bool
    {
        $cache = $this->service('cache');

        return is_object($cache) && method_exists($cache, 'canIncrement') && $cache->canIncrement();
    }

    /**
     * Keys are hashed, cache keys allow only some characters.
     */
    private function cacheKey(string $key): string
    {
        return 'crystal_limiter.'.sha1($key);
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
