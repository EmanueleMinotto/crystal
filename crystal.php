<?php

/*
 * Crystal PHP microframework
 * https://github.com/EmanueleMinotto/crystal
 *
 * Released under the MIT license, see https://github.com/EmanueleMinotto/crystal/blob/master/LICENSE.md
 *
 * This file is built from the src directory of the repository: change those
 * files and run `composer build` instead of editing this file.
 */

/**
 * Autoloading based on the PSR-0 standard and extended predefined configuration
 * https://github.com/php-fig/fig-standards/blob/master/accepted/PSR-0.md
 */
spl_autoload_register(function ($class) {
    // Use predefined paths
    $paths = explode(PATH_SEPARATOR, get_include_path());

    // remove duplicated paths
    $paths = array_values(array_unique($paths));

    // Realpaths, paths not existing are skipped (they'd become the filesystem root)
    $paths = array_filter(array_map('realpath', $paths));

    array_walk($paths, function (&$path) {
        $path = rtrim($path, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
    });

    // Use predefined extensions
    $extensions = explode(',', spl_autoload_extensions());

    // Remove initial backslash `\`
    $class = ltrim($class, chr(92));
    // Explode by `\`
    $tokens = explode(chr(92), $class);
    // Each `_` character in the CLASS NAME is converted to a `DIRECTORY_SEPARATOR`.
    // The `_` character has no special meaning in the namespace.
    $class_tokens = explode('_', array_last($tokens));
    array_pop($tokens);

    array_walk($class_tokens, function (&$class_token) use (&$tokens) {
        $tokens[] = $class_token;
    });

    // Check if file exists and require(_once) it
    foreach ($paths as $path) {
        foreach ($extensions as $extension) {
            $uri = $path.implode(DIRECTORY_SEPARATOR, $tokens).$extension;

            if (file_exists($uri)) {
                // spl_autoload_register returns bool
                // http://it2.php.net/manual/en/function.spl-autoload-register.php
                return (require_once $uri) === 1;
            }
        }
    }

    // spl_autoload_register returns bool
    // http://it2.php.net/manual/en/function.spl-autoload-register.php
    return false;
});

/**
 * Polyfill for array_all() function (PHP < 8.4).
 *
 * @see https://www.php.net/manual/en/function.array-all.php
 */
// @codeCoverageIgnoreStart
if (!function_exists('array_all')) {
    /**
     * Checks if all the elements of the array satisfy the callback.
     *
     * @param  array    $array    Array to check
     * @param  callable $callback Receives the value and the key, returns a truthy value to match
     * @return bool     False as soon as the callback does not match an element, true otherwise (also for empty arrays)
     */
    function array_all(array $array, callable $callback)
    {
        foreach ($array as $key => $value) {
            if (!call_user_func($callback, $value, $key)) {
                return false;
            }
        }

        return true;
    }
}
// @codeCoverageIgnoreEnd

/**
 * Polyfill for array_any() function (PHP < 8.4).
 *
 * @see https://www.php.net/manual/en/function.array-any.php
 */
// @codeCoverageIgnoreStart
if (!function_exists('array_any')) {
    /**
     * Checks if at least one element of the array satisfies the callback.
     *
     * @param  array    $array    Array to check
     * @param  callable $callback Receives the value and the key, returns a truthy value to match
     * @return bool     True as soon as the callback matches an element, false otherwise
     */
    function array_any(array $array, callable $callback)
    {
        foreach ($array as $key => $value) {
            if (call_user_func($callback, $value, $key)) {
                return true;
            }
        }

        return false;
    }
}
// @codeCoverageIgnoreEnd

/**
 * Polyfill for array_find() function (PHP < 8.4).
 *
 * @see https://www.php.net/manual/en/function.array-find.php
 */
// @codeCoverageIgnoreStart
if (!function_exists('array_find')) {
    /**
     * Returns the first element of the array that satisfies the callback.
     *
     * @param  array    $array    Array to search in
     * @param  callable $callback Receives the value and the key, returns a truthy value to match
     * @return mixed    The first matching value, null if there is none
     */
    function array_find(array $array, callable $callback)
    {
        foreach ($array as $key => $value) {
            if (call_user_func($callback, $value, $key)) {
                return $value;
            }
        }

        return null;
    }
}
// @codeCoverageIgnoreEnd

/**
 * Polyfill for array_first() function (PHP < 8.5).
 *
 * @see https://www.php.net/manual/en/function.array-first.php
 */
// @codeCoverageIgnoreStart
if (!function_exists('array_first')) {
    /**
     * Returns the first value of the array.
     *
     * @param  array $array Array to read
     * @return mixed The first value, null for an empty array
     */
    function array_first(array $array)
    {
        // $array is a copy: moving its internal pointer has no side effects
        return [] === $array ? null : reset($array);
    }
}
// @codeCoverageIgnoreEnd

/**
 * Polyfill for array_is_list() function (PHP < 8.1).
 *
 * Checks if an array's keys are consecutive numbers starting from 0.
 * Returns true for empty arrays and arrays with sequential integer keys.
 *
 * @see https://www.php.net/manual/en/function.array-is-list.php
 */
// @codeCoverageIgnoreStart
if (!function_exists('array_is_list')) {
    /**
     * Determines if the given array is a list (sequential integer keys starting from 0).
     *
     * @param  array $array Array to check
     * @return bool  True if array is a list, false otherwise
     */
    function array_is_list($array)
    {
        if ([] === $array || $array === array_values($array)) {
            return true;
        }

        $nextKey = -1;

        foreach ($array as $k => $v) {
            if ($k !== ++$nextKey) {
                return false;
            }
        }

        return true;
    }
}
// @codeCoverageIgnoreEnd

/**
 * Polyfill for array_last() function (PHP < 8.5).
 *
 * @see https://www.php.net/manual/en/function.array-last.php
 */
// @codeCoverageIgnoreStart
if (!function_exists('array_last')) {
    /**
     * Returns the last value of the array.
     *
     * @param  array $array Array to read
     * @return mixed The last value, null for an empty array
     */
    function array_last(array $array)
    {
        // $array is a copy: moving its internal pointer has no side effects
        return [] === $array ? null : end($array);
    }
}
// @codeCoverageIgnoreEnd

/**
 * Polyfill for is_iterable() function (PHP < 7.1).
 *
 * Provides the is_iterable() function if it does not exist, allowing code to check
 * if a variable is iterable (array or Traversable object).
 *
 * @see https://www.php.net/manual/en/function.is-iterable.php
 */

// @codeCoverageIgnoreStart
if (!function_exists('is_iterable')) {
    /**
     * Checks if the given variable is iterable (array or Traversable).
     *
     * @param  mixed $obj Variable to check
     * @return bool  True if iterable, false otherwise
     */
    function is_iterable($obj)
    {
        return is_array($obj) || (is_object($obj) && ($obj instanceof \Traversable));
    }
}
// @codeCoverageIgnoreEnd

/**
 * Polyfill for json_validate() function (PHP < 8.3).
 *
 * @see https://www.php.net/manual/en/function.json-validate.php
 */
// @codeCoverageIgnoreStart
if (!function_exists('json_validate')) {
    /**
     * Checks if a string contains valid JSON.
     *
     * @param  string $json  String to check
     * @param  int    $depth Maximum nesting depth
     * @param  int    $flags Only JSON_INVALID_UTF8_IGNORE is supported
     * @return bool
     */
    function json_validate($json, $depth = 512, $flags = 0)
    {
        json_decode($json, false, $depth, $flags);

        return JSON_ERROR_NONE === json_last_error();
    }
}
// @codeCoverageIgnoreEnd

/**
 * Polyfill for str_contains() function (PHP < 8.0).
 *
 * @see https://www.php.net/manual/en/function.str-contains.php
 */
// @codeCoverageIgnoreStart
if (!function_exists('str_contains')) {
    /**
     * Checks if a string contains a given substring (case-sensitive).
     *
     * @param  string $haystack String to search in
     * @param  string $needle   Substring to search for
     * @return bool   True if $needle is in $haystack (always true for an empty $needle)
     */
    function str_contains($haystack, $needle)
    {
        return '' === $needle || false !== strpos($haystack, $needle);
    }
}
// @codeCoverageIgnoreEnd

/**
 * Polyfill for str_ends_with() function (PHP < 8.0).
 *
 * @see https://www.php.net/manual/en/function.str-ends-with.php
 */
// @codeCoverageIgnoreStart
if (!function_exists('str_ends_with')) {
    /**
     * Checks if a string ends with a given substring.
     *
     * @param  string $haystack String to search in
     * @param  string $needle   Substring to search for
     * @return bool   True if $haystack ends with $needle (always true for an empty $needle)
     */
    function str_ends_with($haystack, $needle)
    {
        return '' === $needle || ('' !== $haystack && 0 === substr_compare($haystack, $needle, -strlen($needle)));
    }
}
// @codeCoverageIgnoreEnd

/**
 * Polyfill for str_starts_with() function (PHP < 8.0).
 *
 * @see https://www.php.net/manual/en/function.str-starts-with.php
 */
// @codeCoverageIgnoreStart
if (!function_exists('str_starts_with')) {
    /**
     * Checks if a string starts with a given substring.
     *
     * @param  string $haystack String to search in
     * @param  string $needle   Substring to search for
     * @return bool   True if $haystack starts with $needle (always true for an empty $needle)
     */
    function str_starts_with($haystack, $needle)
    {
        return '' === $needle || 0 === strncmp($haystack, $needle, strlen($needle));
    }
}
// @codeCoverageIgnoreEnd

/**
 * A PHP (7.0+) microframework based on anonymous functions and classes.
 */
return new class () {
    /**
     * Used to store functions and allow recursive callbacks.
     *
     * @var null|callable
     */
    private $deploy;

    /**
     * Defined matches.
     *
     * @var array
     */
    private $matches = [];

    /**
     * Dependency Injection callbacks, used for settings too.
     *
     * @var array
     */
    private $deps = [];

    /**
     * This variable is a constant during an instance.
     *
     * @var null|string
     */
    private $base;

    /**
     * Whether a route callback has returned a response.
     *
     * @var bool
     */
    private $responded = false;

    /**
     * State of the routing: priorities still to be matched, whether a route
     * matched, the methods of routes matching only the path and whether a
     * route callback was invoked (used by the first match mode).
     *
     * @var array
     */
    private $routing = [
        'pending' => 0,
        'matched' => false,
        'methods' => [],
        'finalizer' => false,
        'invoked' => false,
    ];

    public function __construct()
    {
        // services write on $deps, so it has to be bound to the property
        $deps = &$this->deps;

        /**
         * Authentication and authorization built on native sessions and password hashing.
         *
         * Users are loaded through callbacks, so any representation (array, object)
         * and any storage can be used. Only the user identifier is stored in the session.
         * Gates are named callbacks used to authorize actions of the current user.
         *
         * @link https://www.php.net/manual/en/book.session.php
         * @link https://www.php.net/manual/en/book.password.php
         */
        $deps['auth'] = new class ($deps) {
            /**
             * Dynamic set of dependencies, used to retrieve the listener and database services.
             *
             * @var array
             */
            private $deps;

            /**
             * Callback loading a user by its identifier.
             *
             * @var callable|null
             */
            private $findById;

            /**
             * Callback loading a user by its login identifier (email, username, ...).
             *
             * @var callable|null
             */
            private $findByIdentifier;

            /**
             * Callback storing a new password hash for a user.
             *
             * @var callable|null
             */
            private $rehash;

            /**
             * User fields containing the identifier and the password hash.
             *
             * @var string[]
             */
            private $fields = [
                'id' => 'id',
                'password' => 'password',
            ];

            /**
             * Key used to store the user identifier in the session.
             *
             * @var string
             */
            private $sessionKey = 'crystal_auth';

            /**
             * Current user, false when not loaded yet.
             *
             * @var mixed
             */
            private $user = false;

            /**
             * Defined gates, ability => callable.
             *
             * @var callable[]
             */
            private $gates = [];

            /**
             * Callback loading a user by its bearer token.
             *
             * @var callable|null
             */
            private $findByToken;

            /**
             * Whether the current user has been authenticated by a bearer token.
             *
             * @var bool
             */
            private $viaToken = false;

            /**
             * Callbacks storing, finding and removing the remember-me tokens, and their lifetime.
             *
             * @var array|null
             */
            private $remember;

            /**
             * Name of the remember-me cookie.
             *
             * @var string
             */
            private $rememberCookie = 'crystal_remember';

            /**
             * Keep the remember-me cookie when its token isn't found.
             *
             * @var bool
             */
            private $keepUnknownRemember = false;

            /**
             * Maximum login attempts and the seconds before they're reset.
             *
             * @var array|null
             */
            private $throttle;

            /**
             * Login page of the guests of protected routes, null for a 401 response.
             *
             * @var string|null
             */
            private $loginUrl;

            /**
             * @param array $deps Dynamic set of dependencies.
             */
            public function __construct(array &$deps = [])
            {
                $this->deps = &$deps;
            }

            // === CONFIGURATION ===
            /**
             * Set the callbacks used to load users.
             *
             * @param callable      $findById         Receives the user identifier, returns the user or null
             * @param callable|null $findByIdentifier Receives the login identifier, returns the user or null
             */
            public function setProvider(callable $findById, $findByIdentifier = null)
            {
                assert(is_null($findByIdentifier) || is_callable($findByIdentifier));

                $this->findById = $findById;
                $this->findByIdentifier = $findByIdentifier;
                $this->user = false;
            }

            /**
             * Load users from a table using the database service.
             *
             * Outdated password hashes are updated automatically.
             *
             * @param string      $table      Users table
             * @param string      $identifier Column used to log in
             * @param string|null $token      Column containing the hashed bearer tokens
             */
            public function useDatabase(string $table = 'users', string $identifier = 'email', $token = null)
            {
                assert(is_null($token) || is_string($token));

                $this->setProvider(function ($id) use ($table) {
                    return $this->service('database')->read($table, $id, $this->fields['id']);
                }, function ($value) use ($table, $identifier) {
                    return $this->service('database')->read($table, $value, $identifier);
                });

                if (!is_null($token)) {
                    $this->setTokenProvider(function ($value) use ($table, $token) {
                        return $this->service('database')->read($table, $this->hashToken($value), $token);
                    });
                }

                $this->onRehash(function ($user, $hash) use ($table) {
                    $this->service('database')->update(
                        $table,
                        [$this->fields['password'] => $hash],
                        $this->field($user, 'id'),
                        $this->fields['id']
                    );
                });
            }

            /**
             * Change the user fields containing the identifier and the password hash.
             */
            public function setFields(string $id, string $password)
            {
                $this->fields = [
                    'id' => $id,
                    'password' => $password,
                ];
            }

            /**
             * Set the callback storing a new password hash, it receives the user and the hash.
             */
            public function onRehash(callable $callback)
            {
                $this->rehash = $callback;
            }

            /**
             * Change the key used to store the user identifier in the session.
             */
            public function setSessionKey(string $key)
            {
                $this->sessionKey = $key;
            }

            /**
             * Send the guests of protected routes (`protect()` without `$onFail` and
             * `middleware()`) to the login page, instead of a 401 response.
             *
             * Requests asking for JSON or with a bearer token still receive a 401
             * response, the requested URL of GET requests is used by `intended()`.
             */
            public function setLoginUrl(string $url)
            {
                $this->loginUrl = $url;
            }

            /**
             * Limit the failed login attempts for each identifier and IP address.
             *
             * @param int $maxAttempts  Failed attempts allowed
             * @param int $decaySeconds Seconds before the attempts are reset
             */
            public function throttle(int $maxAttempts = 5, int $decaySeconds = 60)
            {
                $this->throttle = [
                    'max' => $maxAttempts,
                    'decay' => $decaySeconds,
                ];
            }

            /**
             * Set the callback loading a user by its bearer token, it returns the user or null.
             */
            public function setTokenProvider(callable $findByToken)
            {
                $this->findByToken = $findByToken;
                $this->user = false;
            }

            /**
             * Set the callbacks used to remember users after the session ends.
             *
             * @param callable $save     Receives selector, hashed validator, user identifier and expiration timestamp
             * @param callable $find     Receives the selector, returns ['hash' => ..., 'user_id' => ..., 'expires' => ...] or null
             * @param callable $forget   Receives the selector
             * @param int      $lifetime Seconds before the token expires
             */
            public function setRememberProvider(callable $save, callable $find, callable $forget, int $lifetime = 2592000)
            {
                $this->remember = [
                    'save' => $save,
                    'find' => $find,
                    'forget' => $forget,
                    'lifetime' => $lifetime,
                ];
            }

            /**
             * Store the remember-me tokens in a table using the database service.
             *
             * The table is created on first use.
             */
            public function rememberWithDatabase(string $table = 'crystal_remember_tokens', int $lifetime = 2592000)
            {
                $created = false;
                $database = function () use ($table, &$created) {
                    $database = $this->service('database');

                    if (!$created) {
                        $database->query(sprintf(
                            'CREATE TABLE IF NOT EXISTS %s (selector VARCHAR(255) NOT NULL PRIMARY KEY, hash VARCHAR(255) NOT NULL, user_id VARCHAR(255) NOT NULL, expires INT NOT NULL)',
                            $database->quoteIdentifier($table)
                        ));
                        $created = true;
                    }

                    return $database;
                };

                $this->setRememberProvider(function ($selector, $hash, $id, $expires) use ($database, $table) {
                    // the tokens of the users who never came back are removed from time to time
                    if (1 === mt_rand(1, 20)) {
                        $database()->query(sprintf('DELETE FROM %s WHERE expires < ?', $database()->quoteIdentifier($table)), [time()]);
                    }

                    $database()->create($table, [
                        'selector' => $selector,
                        'hash' => $hash,
                        'user_id' => $id,
                        'expires' => $expires,
                    ]);
                }, function ($selector) use ($database, $table) {
                    return $database()->read($table, $selector, 'selector');
                }, function ($selector) use ($database, $table) {
                    $database()->delete($table, $selector, 'selector');
                }, $lifetime);
            }

            /**
             * Change the name of the remember-me cookie.
             */
            public function setRememberCookie(string $name)
            {
                $this->rememberCookie = $name;
            }

            /**
             * Keep the remember-me cookie when its token isn't found.
             *
             * Tokens work once: when the browser sends two requests with the same cookie at the same time, the second one
             * doesn't find the token the first one replaced. By default its response removes the cookie (and the user is
             * logged out), enabled this leaves the cookie alone, the response of the first request has the new one.
             * Cookies with a wrong validator or an expired token are removed anyway.
             */
            public function keepUnknownRememberCookie(bool $keep = true)
            {
                $this->keepUnknownRemember = $keep;
            }

            // === PASSWORDS ===
            /**
             * @link https://www.php.net/manual/en/function.password-hash.php
             */
            public function hash(string $password): string
            {
                return password_hash($password, PASSWORD_DEFAULT);
            }

            /**
             * @link https://www.php.net/manual/en/function.password-verify.php
             */
            public function verify(string $password, string $hash): bool
            {
                return password_verify($password, $hash);
            }

            /**
             * @link https://www.php.net/manual/en/function.password-needs-rehash.php
             */
            public function needsRehash(string $hash): bool
            {
                return password_needs_rehash($hash, PASSWORD_DEFAULT);
            }

            // === TOKENS ===
            /**
             * Random token, to be given to the user once and stored hashed.
             */
            public function generateToken(): string
            {
                return bin2hex(random_bytes(32));
            }

            public function hashToken(string $token): string
            {
                return hash('sha256', $token);
            }

            // === ONE-TIME PASSWORDS ===
            /**
             * New secret for the one-time passwords, in the Base32 encoding (RFC 4648) used by the
             * authenticator apps. Store it for the user (it's needed to verify the codes) and show it
             * once, as a QR code of `totpUri()` or as text.
             *
             * @param int $bytes Length of the secret, 20 bytes (160 bits) are the recommended ones
             */
            public function generateSecret(int $bytes = 20): string
            {
                return $this->base32Encode(random_bytes(max(10, $bytes)));
            }

            /**
             * Counter based one-time password (HOTP, RFC 4226).
             *
             * @param string $secret    Secret in Base32
             * @param int    $counter   Moving factor
             * @param int    $digits    6 to 8
             * @param string $algorithm `sha1`, `sha256` or `sha512`
             *
             * @throws InvalidArgumentException When the secret or the algorithm aren't valid
             */
            public function hotp(string $secret, int $counter, int $digits = 6, string $algorithm = 'sha1'): string
            {
                $algorithm = strtolower($algorithm);

                if (!in_array($algorithm, ['sha1', 'sha256', 'sha512'], true)) {
                    throw new InvalidArgumentException('The algorithm of the one-time passwords must be sha1, sha256 or sha512.');
                }

                $digits = max(6, min(8, $digits));
                $hash = hash_hmac($algorithm, pack('N2', ($counter >> 32) & 0xFFFFFFFF, $counter & 0xFFFFFFFF), $this->base32Decode($secret), true);

                // dynamic truncation
                $offset = ord($hash[strlen($hash) - 1]) & 0x0F;
                $number = ((ord($hash[$offset]) & 0x7F) << 24)
                    | (ord($hash[$offset + 1]) << 16)
                    | (ord($hash[$offset + 2]) << 8)
                    | ord($hash[$offset + 3]);

                return str_pad((string) ($number % (10 ** $digits)), $digits, '0', STR_PAD_LEFT);
            }

            /**
             * Time based one-time password (TOTP, RFC 6238): the code of the authenticator apps.
             *
             * Options: `time` (Unix timestamp, now), `digits` (6), `period` (seconds of a code, 30)
             * and `algorithm` (`sha1`, the one all the apps support).
             *
             * @param string $secret  Secret in Base32
             * @param array  $options See above
             *
             * @throws InvalidArgumentException When the secret or the algorithm aren't valid
             */
            public function totp(string $secret, array $options = []): string
            {
                $options += ['time' => time(), 'digits' => 6, 'period' => 30, 'algorithm' => 'sha1'];

                return $this->hotp($secret, $this->totpStep($options), (int) $options['digits'], (string) $options['algorithm']);
            }

            /**
             * Whether a code of the authenticator app is valid: the ones of the previous and next
             * periods are accepted too, to tolerate the difference between the clocks.
             *
             * The same code is valid until its period ends: to refuse it twice store the `$step`
             * of the accepted code and pass it as the `after` option the next time.
             *
             * Options are the ones of `totp()` and `window` (periods checked before and after the
             * current one, 1) and `after` (the codes of this step and the previous ones are refused).
             *
             * @param string   $secret  Secret in Base32
             * @param string   $code    Code typed by the user, spaces are ignored
             * @param array    $options See above
             * @param int|null $step    Receives the step of the valid code
             *
             * @throws InvalidArgumentException When the secret or the algorithm aren't valid
             */
            public function verifyTotp(string $secret, string $code, array $options = [], &$step = null): bool
            {
                $options += ['time' => time(), 'digits' => 6, 'period' => 30, 'algorithm' => 'sha1', 'window' => 1, 'after' => null];

                $digits = max(6, min(8, (int) $options['digits']));
                $code = str_replace(' ', '', $code);

                if (!preg_match('/^[0-9]{'.$digits.'}$/', $code)) {
                    return false;
                }

                $current = $this->totpStep($options);
                $window = max(0, (int) $options['window']);

                // every step is checked to take the same time whatever the code is
                $found = null;

                for ($candidate = $current - $window; $candidate <= $current + $window; ++$candidate) {
                    if ($candidate < 0 || (!is_null($options['after']) && $candidate <= (int) $options['after'])) {
                        continue;
                    }

                    if (hash_equals($this->hotp($secret, $candidate, $digits, (string) $options['algorithm']), $code) && is_null($found)) {
                        $found = $candidate;
                    }
                }

                if (is_null($found)) {
                    return false;
                }

                $step = $found;

                return true;
            }

            /**
             * The `otpauth://` address of a secret (Key URI Format), the content of the QR code
             * scanned by the authenticator apps.
             *
             * Options: `digits`, `period` and `algorithm`, like `totp()`, are added when they aren't the defaults.
             *
             * @param string $secret  Secret in Base32
             * @param string $account Name of the user, like the email address
             * @param string $issuer  Name of the application, shown by the apps
             * @param array  $options See above
             */
            public function totpUri(string $secret, string $account, string $issuer = '', array $options = []): string
            {
                $query = ['secret' => strtoupper(str_replace(' ', '', $secret))];

                if ('' !== $issuer) {
                    $query['issuer'] = $issuer;
                }

                $algorithm = strtoupper((string) ($options['algorithm'] ?? 'sha1'));

                if ('SHA1' !== $algorithm) {
                    $query['algorithm'] = $algorithm;
                }

                if (6 !== (int) ($options['digits'] ?? 6)) {
                    $query['digits'] = (int) $options['digits'];
                }

                if (30 !== (int) ($options['period'] ?? 30)) {
                    $query['period'] = (int) $options['period'];
                }

                $label = ('' !== $issuer ? rawurlencode($issuer).':' : '').rawurlencode($account);

                return 'otpauth://totp/'.$label.'?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986);
            }

            /**
             * Time step of a TOTP.
             */
            private function totpStep(array $options): int
            {
                return (int) floor((int) $options['time'] / max(1, (int) $options['period']));
            }

            /**
             * Base32 encoding (RFC 4648) without padding.
             */
            private function base32Encode(string $data): string
            {
                $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
                $bits = '';

                foreach (str_split($data) as $char) {
                    $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
                }

                $encoded = '';

                foreach (str_split($bits, 5) as $chunk) {
                    $encoded .= $alphabet[bindec(str_pad($chunk, 5, '0'))];
                }

                return $encoded;
            }

            /**
             * Base32 decoding, case, spaces, hyphens and padding are ignored.
             *
             * @throws InvalidArgumentException When it has other characters
             */
            private function base32Decode(string $secret): string
            {
                $secret = strtoupper(rtrim(str_replace([' ', '-'], '', $secret), '='));

                if ('' === $secret || !preg_match('/^[A-Z2-7]+$/', $secret)) {
                    throw new InvalidArgumentException('The secret of the one-time passwords must be a Base32 string.');
                }

                $bits = '';

                foreach (str_split($secret) as $char) {
                    $bits .= str_pad(decbin(strpos('ABCDEFGHIJKLMNOPQRSTUVWXYZ234567', $char)), 5, '0', STR_PAD_LEFT);
                }

                $decoded = '';

                foreach (str_split($bits, 8) as $byte) {
                    if (8 === strlen($byte)) {
                        $decoded .= chr(bindec($byte));
                    }
                }

                return $decoded;
            }

            // === AUTHENTICATION ===
            /**
             * Verify the credentials and log in the user.
             */
            public function attempt(string $identifier, string $password, bool $remember = false): bool
            {
                if (is_null($this->findByIdentifier)) {
                    throw new Exception('No provider defined to find users by identifier.');
                }

                if ($this->lockedFor($identifier) > 0) {
                    $this->dispatch('auth:lockout', null, $identifier);

                    return false;
                }

                // counted before verifying: parallel requests can't all pass the check above
                $counted = !is_null($this->throttle) && $this->atomicCount();

                if ($counted && $this->hit($identifier) > $this->throttle['max']) {
                    $this->dispatch('auth:lockout', null, $identifier);

                    return false;
                }

                $user = call_user_func($this->findByIdentifier, $identifier);
                $hash = is_null($user) ? null : $this->field($user, 'password');

                if (!is_string($hash)) {
                    // hashing costs like verifying, the response time doesn't reveal if the user exists
                    $this->hash($password);
                    $user = null;
                }

                if (is_null($user) || !$this->verify($password, $hash)) {
                    if (!$counted) {
                        $this->hit($identifier);
                    }

                    $this->dispatch('auth:failed', null, $identifier);

                    return false;
                }

                if (!is_null($this->throttle)) {
                    foreach (['', '.count', '.reset'] as $suffix) {
                        $this->service('cache')->delete($this->throttleKey($identifier).$suffix);
                    }
                }

                if (!is_null($this->rehash) && $this->needsRehash($hash)) {
                    call_user_func($this->rehash, $user, $this->hash($password));
                }

                $this->login($user, $remember);

                return true;
            }

            /**
             * Log in a user without checking the credentials.
             *
             * @param mixed $user     User to log in
             * @param bool  $remember Remember the user after the session ends
             */
            public function login($user, bool $remember = false)
            {
                $id = $this->field($user, 'id');

                if (is_null($id)) {
                    throw new Exception(sprintf('The user has no "%s" field.', $this->fields['id']));
                }

                if ($remember && is_null($this->remember)) {
                    throw new Exception('No provider defined to remember users.');
                }

                $this->renew();
                $this->service('session')->set($this->sessionKey, $id);

                if ($remember) {
                    $this->rememberUser($id);
                }

                $this->user = $user;
                $this->viaToken = false;
                $this->dispatch('auth:login', $user);
            }

            public function logout()
            {
                $user = $this->user();

                $this->service('session')->remove($this->sessionKey);
                $this->renew();
                $this->forgetUser();

                $this->user = null;
                $this->viaToken = false;

                if (!is_null($user)) {
                    $this->dispatch('auth:logout', $user);
                }
            }

            /**
             * Current user, null when not authenticated.
             *
             * Users are authenticated by the bearer token (when a token provider is
             * defined and the request has one), by the session or by the remember-me cookie.
             */
            public function user()
            {
                if (false !== $this->user) {
                    return $this->user;
                }

                $this->user = null;
                $this->viaToken = false;
                $token = $this->bearerToken();

                if (!is_null($token) && !is_null($this->findByToken)) {
                    // the session isn't used by requests with a bearer token
                    $this->user = call_user_func($this->findByToken, $token);
                    $this->viaToken = !is_null($this->user);

                    return $this->user;
                }

                $session = $this->service('session');
                $id = $session->get($this->sessionKey);

                if (!is_null($id) && !is_null($this->findById)) {
                    $this->user = call_user_func($this->findById, $id);

                    if (is_null($this->user)) {
                        // the user doesn't exist anymore
                        $session->remove($this->sessionKey);
                    }
                }

                if (is_null($this->user) && !is_null($this->remember) && !is_null($this->findById)) {
                    $this->user = $this->recallUser();
                }

                return $this->user;
            }

            /**
             * Whether the current user has been authenticated by a bearer token.
             */
            public function viaToken(): bool
            {
                $this->user();

                return $this->viaToken;
            }

            /**
             * Seconds before the identifier can be used again to log in, 0 when it isn't locked.
             */
            public function lockedFor(string $identifier): int
            {
                if (is_null($this->throttle)) {
                    return 0;
                }

                $attempts = $this->attempts($identifier);

                if (!is_array($attempts) || $attempts['count'] < $this->throttle['max']) {
                    return 0;
                }

                return max(0, $attempts['reset'] - time());
            }

            public function check(): bool
            {
                return !is_null($this->user());
            }

            public function id()
            {
                $user = $this->user();

                return is_null($user) ? null : $this->field($user, 'id');
            }

            // === AUTHORIZATION ===
            /**
             * Define a gate, the callback receives the current user and the arguments passed to `can`.
             */
            public function define(string $ability, callable $callback)
            {
                $this->gates[$ability] = $callback;
            }

            /**
             * Check if the current user is authorized, guests are never authorized.
             */
            public function can(string $ability, ...$args): bool
            {
                if (!isset($this->gates[$ability])) {
                    throw new Exception(sprintf('Gate "%s" not defined.', $ability));
                }

                $user = $this->user();

                if (is_null($user)) {
                    return false;
                }

                array_unshift($args, $user);

                return (bool) call_user_func_array($this->gates[$ability], $args);
            }

            /**
             * Wrap a route callback, it's invoked only for authenticated (and authorized) users.
             *
             * Without `$onFail` the response status code is set to 401 (guest) or 403 (forbidden).
             * The gate and `$onFail` receive the same arguments of the route callback.
             *
             * @param callable      $callback Route callback
             * @param callable|null $onFail   Callback invoked when the access is denied
             * @param string|null   $ability  Gate checked after the authentication
             *
             * @return callable
             */
            public function protect(callable $callback, $onFail = null, $ability = null)
            {
                assert(is_null($onFail) || is_callable($onFail));
                assert(is_null($ability) || is_string($ability));

                return new class ($this, $callback, $onFail, $ability) {
                    private $auth;
                    private $callback;
                    private $onFail;
                    private $ability;

                    public function __construct($auth, callable $callback, $onFail, $ability)
                    {
                        $this->auth = $auth;
                        $this->callback = $callback;
                        $this->onFail = $onFail;
                        $this->ability = $ability;
                    }

                    public function __invoke(...$args)
                    {
                        $status = !$this->auth->check() ? 401 : null;

                        if (is_null($status) && !is_null($this->ability) && !$this->auth->can($this->ability, ...$args)) {
                            $status = 403;
                        }

                        if (is_null($status)) {
                            return call_user_func_array($this->callback, $args);
                        }

                        if (!is_null($this->onFail)) {
                            return call_user_func_array($this->onFail, $args);
                        }

                        $redirect = 401 === $status ? $this->auth->loginRedirect() : null;

                        if (!is_null($redirect)) {
                            return $redirect;
                        }

                        http_response_code($status);
                    }

                    /**
                     * Wrapped callback, used by the router to read the parameters names.
                     */
                    public function getCrystalCallable()
                    {
                        return is_object($this->callback) && method_exists($this->callback, 'getCrystalCallable')
                            ? $this->callback->getCrystalCallable()
                            : $this->callback;
                    }
                };
            }

            /**
             * Middleware allowing only authenticated (and authorized) users.
             *
             * Guests receive a 401 response, unauthorized users a 403 one.
             * The gate receives the current user and the request.
             *
             * @param string|null $ability Gate checked after the authentication
             *
             * @return callable
             */
            public function middleware($ability = null)
            {
                assert(is_null($ability) || is_string($ability));

                return function ($request, callable $next) use ($ability) {
                    if (!$this->check()) {
                        return $this->loginRedirect() ?: $this->service('response')->setStatus(401);
                    }

                    if (!is_null($ability) && !$this->can($ability, $request)) {
                        return $this->service('response')->setStatus(403);
                    }

                    return $next();
                };
            }

            /**
             * Response sending a guest to the login page set with `setLoginUrl()`,
             * null when it isn't set or the request asks for JSON or has a bearer token.
             *
             * @return object|null
             */
            public function loginRedirect()
            {
                if (is_null($this->loginUrl) || !is_null($this->bearerToken())) {
                    return null;
                }

                $request = $this->service('request');

                if (false !== stripos((string) $request->header('Accept', ''), 'json') || $request->isJson()) {
                    return null;
                }

                if ('GET' === $request->method() && !empty($_SERVER['REQUEST_URI'])) {
                    $this->service('session')->set('crystal_intended', $_SERVER['REQUEST_URI']);
                }

                return $this->service('response')->redirect($this->loginUrl);
            }

            /**
             * Response sending the user to the page requested before the login
             * (see `setLoginUrl()`), or to the default URL.
             *
             * @return object
             */
            public function intended(string $default = '/')
            {
                $session = $this->service('session');
                $url = $session->get('crystal_intended');
                $session->remove('crystal_intended');

                // only paths of this website, "//example.com" and "/\example.com" would be another one
                if (!is_string($url) || !preg_match('#^/(?![/\\\\])#', $url)) {
                    $url = $default;
                }

                return $this->service('response')->redirect($url);
            }

            // === INTERNALS ===
            /**
             * Regenerate the session identifier (and the CSRF token) to prevent session fixation.
             */
            private function renew()
            {
                $this->service('session')->regenerate();

                if (!empty($this->deps['csrf'])) {
                    $this->service('csrf')->regenerate();
                }
            }

            /**
             * Bearer token of the `Authorization` header.
             *
             * @return string|null
             */
            private function bearerToken()
            {
                $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';

                return preg_match('#^Bearer\s+(\S+)$#i', $header, $matches) ? $matches[1] : null;
            }

            /**
             * Failed login attempts of the current window, null when there are none.
             *
             * @return array|null `count` and `reset` (timestamp)
             */
            private function attempts(string $identifier)
            {
                $cache = $this->service('cache');
                $key = $this->throttleKey($identifier);

                if (!$this->atomicCount()) {
                    return $cache->get($key);
                }

                $count = $cache->get($key.'.count');
                $reset = $cache->get($key.'.reset');

                if (!is_int($count)) {
                    return null;
                }

                // the reset time is written just after the first attempt
                return ['count' => $count, 'reset' => is_int($reset) ? $reset : time() + 1];
            }

            /**
             * Whether the cache driver counts without losing attempts (see `cache->canIncrement()`).
             */
            private function atomicCount(): bool
            {
                $cache = $this->service('cache');

                return is_object($cache) && method_exists($cache, 'canIncrement') && $cache->canIncrement();
            }

            /**
             * Count a failed login attempt.
             */
            private function hit(string $identifier)
            {
                if (is_null($this->throttle)) {
                    return;
                }

                $cache = $this->service('cache');
                $key = $this->throttleKey($identifier);

                if ($this->atomicCount()) {
                    $decay = max(1, $this->throttle['decay']);

                    $count = $cache->increment($key.'.count', $decay);

                    // the driver can keep the counter of the previous window for a moment after its end
                    if ($count > 1 && is_int($reset = $cache->get($key.'.reset')) && $reset <= time()) {
                        $cache->delete($key.'.count');
                        $count = $cache->increment($key.'.count', $decay);
                    }

                    if (1 === $count) {
                        $cache->set($key.'.reset', time() + $decay, $decay);
                    }

                    return $count;
                }

                $attempts = $cache->get($key);

                if (!is_array($attempts) || $attempts['reset'] <= time()) {
                    $attempts = [
                        'count' => 0,
                        'reset' => time() + $this->throttle['decay'],
                    ];
                }

                ++$attempts['count'];
                $cache->set($key, $attempts, max(1, $attempts['reset'] - time()));
            }

            /**
             * Cache key of the failed login attempts, for the identifier and the IP address.
             */
            private function throttleKey(string $identifier): string
            {
                // the address of the client, like the rate limiter: behind trusted proxies it isn't the one of the proxy
                $ip = (string) $this->service('request')->ip();

                return 'crystal_auth_throttle.'.sha1(strtolower($identifier).'|'.$ip);
            }

            /**
             * Create a remember-me token and send its cookie.
             *
             * The cookie contains a selector, used to find the token, and a validator
             * stored hashed, so a leaked storage can't be used to log in.
             */
            private function rememberUser($id)
            {
                $selector = bin2hex(random_bytes(12));
                $validator = $this->generateToken();
                $expires = time() + $this->remember['lifetime'];

                call_user_func($this->remember['save'], $selector, $this->hashToken($validator), $id, $expires);
                $this->cookie($selector.':'.$validator, $expires);
            }

            /**
             * Remove the remember-me token of the current request and its cookie.
             */
            private function forgetUser()
            {
                if (is_null($this->remember)) {
                    return;
                }

                $selector = $this->rememberSelector();

                if (!is_null($selector)) {
                    call_user_func($this->remember['forget'], $selector[0]);
                    $this->cookie('', time() - 3600);
                }
            }

            /**
             * Log in the user of the remember-me cookie, the token is replaced by a new one.
             */
            private function recallUser()
            {
                $selector = $this->rememberSelector();

                if (is_null($selector)) {
                    return null;
                }

                list($selector, $validator) = $selector;
                $token = call_user_func($this->remember['find'], $selector);

                if (!is_null($token)) {
                    // tokens are used once, invalid validators can be a theft attempt
                    call_user_func($this->remember['forget'], $selector);
                }

                $user = is_array($token) && (int) $token['expires'] >= time() && hash_equals((string) $token['hash'], $this->hashToken($validator))
                    ? call_user_func($this->findById, $token['user_id'])
                    : null;

                if (is_null($user)) {
                    if (!is_null($token) || !$this->keepUnknownRemember) {
                        $this->cookie('', time() - 3600);
                    }

                    return null;
                }

                $this->renew();
                $this->service('session')->set($this->sessionKey, $token['user_id']);
                $this->rememberUser($token['user_id']);
                $this->dispatch('auth:login', $user);

                return $user;
            }

            /**
             * Selector and validator of the remember-me cookie.
             *
             * @return string[]|null
             */
            private function rememberSelector()
            {
                $cookie = $_COOKIE[$this->rememberCookie] ?? null;

                if (!is_string($cookie) || !preg_match('#^([a-f0-9]+):([a-f0-9]+)$#', $cookie, $matches)) {
                    return null;
                }

                return [$matches[1], $matches[2]];
            }

            /**
             * Send the remember-me cookie, an empty value removes it.
             */
            private function cookie(string $value, int $expires)
            {
                if ('' === $value) {
                    unset($_COOKIE[$this->rememberCookie]);
                } else {
                    $_COOKIE[$this->rememberCookie] = $value;
                }

                if (empty($_SERVER['REQUEST_URI'])) {
                    return;
                }

                $secure = !empty($_SERVER['HTTPS']) && 'off' !== strtolower($_SERVER['HTTPS']);

                if (PHP_VERSION_ID >= 70300) {
                    setcookie($this->rememberCookie, $value, [
                        'expires' => $expires,
                        'path' => '/',
                        'secure' => $secure,
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ]);
                } else {
                    setcookie($this->rememberCookie, $value, $expires, '/', '', $secure, true);
                }
            }

            /**
             * Read a field from an array or an object.
             */
            private function field($user, string $name)
            {
                $field = $this->fields[$name];

                if (is_array($user) || $user instanceof ArrayAccess) {
                    return $user[$field] ?? null;
                }

                return is_object($user) && isset($user->{$field}) ? $user->{$field} : null;
            }

            /**
             * Dispatch an event using the listener service, when available.
             */
            private function dispatch(string $name, $user, $identifier = null)
            {
                if (empty($this->deps['listener'])) {
                    return;
                }

                $this->service('listener')->dispatch(new class ($name, $user, $identifier) {
                    public $name;
                    public $user;
                    public $identifier;

                    public function __construct(string $name, $user, $identifier)
                    {
                        $this->name = $name;
                        $this->user = $user;
                        $this->identifier = $identifier;
                    }

                    public function getCrystalEventName()
                    {
                        return $this->name;
                    }
                });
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

        /**
         * Exposes a PSR-16-like cache object via $deps['cache'] supporting:
         * - get, set, delete, clear
         * - getMultiple, setMultiple, deleteMultiple
         * - has
         * - withNamespace, to isolate keys in (nested) namespaces
         *
         * Keys must be non-empty strings matching /^[A-Za-z0-9_.-]+$/.
         * Values can be any serializable PHP value.
         *
         * Drivers: apcu (default), array, filename, database, memcached, redis,
         * chain, custom.
         *
         * @see https://www.php.net/manual/en/book.apcu.php
         * @see https://www.php.net/manual/en/book.memcached.php
         * @see https://github.com/phpredis/phpredis
         */
        $deps['cache'] = new class ($deps) {
            /**
             * Dynamic set of dependencies, used to retrieve the listener service.
             *
             * @var array
             */
            private $deps;

            public function __construct(array &$deps = [])
            {
                $this->deps = &$deps;
            }

            /**
             * Active driver instance.
             *
             * @var object|null
             */
            private static $driver = null;

            /**
             * Prefix of the keys of this instance, empty for the root namespace.
             * Each namespace is followed by ":", a character not allowed in keys, so
             * namespaced keys can't collide with the keys of other namespaces.
             *
             * @var string
             */
            private $namespace = '';

            /**
             * Configure the cache driver.
             *
             * Built-in drivers:
             *   setDriver('apcu')                  — APCu (default)
             *   setDriver('array')                 — in memory, for the current request only
             *   setDriver('filename', '/path/dir') — filesystem
             *   setDriver('database', $pdo)        — PDO (MySQL/SQLite)
             *   setDriver('memcached', $memcached) — Memcached instance (memcached extension)
             *   setDriver('redis', $redis)         — Redis instance (redis extension)
             *   setDriver('chain', [...])          — list of drivers, from the fastest to the slowest
             *
             * Custom driver (must implement get/set/delete/has/clear, clearPrefix is
             * optional and required only to clear a namespace):
             *   setDriver($customObject)
             *
             * Options (all optional, they don't change the default behavior):
             *   allowed_classes — true (default), false or a list of class names that
             *                     can be read back from the cache by the filename,
             *                     database and redis drivers. With false (or a list)
             *                     a forged entry can't build objects of other classes.
             *   gc              — filename and database drivers: N removes the expired
             *                     entries on about 1 write out of N, 0 (default) never
             *                     removes them unless their key is read.
             *
             * @param  string|object             $driver  Driver name or custom driver object
             * @param  mixed                     $config  Driver-specific configuration
             * @param  array                     $options Options of the drivers
             * @throws \InvalidArgumentException If driver is unknown, custom object is invalid or options are invalid
             * @throws \RuntimeException         If driver cannot be initialised
             */
            public static function setDriver($driver, $config = null, array $options = [])
            {
                static::$driver = static::createDriver($driver, $config, $options);
            }

            /**
             * Creates a driver instance, used by setDriver and by the chain driver.
             *
             * @param  string|object             $driver  Driver name or custom driver object
             * @param  mixed                     $config  Driver-specific configuration
             * @param  array                     $options Options of the drivers, see setDriver
             * @return object
             * @throws \InvalidArgumentException If driver is unknown, custom object is invalid or options are invalid
             * @throws \RuntimeException         If driver cannot be initialised
             */
            private static function createDriver($driver, $config = null, array $options = [])
            {
                $unknown = array_diff(array_keys($options), ['allowed_classes', 'gc']);

                if (!empty($unknown)) {
                    throw new \InvalidArgumentException('Unknown cache options: '.implode(', ', $unknown));
                }

                $allowedClasses = $options['allowed_classes'] ?? true;
                $gc = $options['gc'] ?? 0;

                if (!is_bool($allowedClasses) && !is_array($allowedClasses)) {
                    throw new \InvalidArgumentException('The allowed_classes option must be a boolean or a list of class names');
                }

                if (!is_int($gc) || $gc < 0) {
                    throw new \InvalidArgumentException('The gc option must be a non-negative integer');
                }

                if (is_object($driver)) {
                    $required = ['get', 'set', 'delete', 'has', 'clear'];
                    $missing = [];

                    foreach ($required as $method) {
                        if (!method_exists($driver, $method)) {
                            $missing[] = $method;
                        }
                    }

                    if (!empty($missing)) {
                        throw new \InvalidArgumentException(
                            'Custom driver is missing methods: '.implode(', ', $missing)
                        );
                    }

                    return $driver;
                }

                switch ($driver) {
                    case 'apcu':
                        if (!function_exists('apcu_enabled') || !apcu_enabled()) {
                            throw new \RuntimeException('APCu is not available or not enabled');
                        }

                        return new class () {
                            public function get($key, $default = null)
                            {
                                $success = false;
                                $value = apcu_fetch($key, $success);

                                return $success ? $value : $default;
                            }

                            public function set($key, $value, $ttl = null)
                            {
                                return apcu_store($key, $value, $ttl ?? 0);
                            }

                            public function delete($key)
                            {
                                return apcu_delete($key);
                            }

                            public function clear()
                            {
                                return apcu_clear_cache();
                            }

                            public function has($key)
                            {
                                return apcu_exists($key);
                            }

                            public function incrementAtomic($key, $ttl, $by)
                            {
                                // the add is retried: the key can expire between it and the increment
                                for ($attempt = 0; $attempt < 2; $attempt++) {
                                    apcu_add($key, 0, $ttl ?? 0);
                                    $value = apcu_inc($key, $by, $success);

                                    if ($success) {
                                        return $value;
                                    }
                                }

                                return false;
                            }

                            public function clearPrefix($prefix)
                            {
                                apcu_delete(new \APCUIterator('/^'.preg_quote($prefix, '/').'/', APC_ITER_KEY));

                                return true;
                            }
                        };

                    case 'array':
                        return new class () {
                            /**
                             * Serialized values and expiration timestamps, by key.
                             *
                             * @var array
                             */
                            private $items = [];

                            public function get($key, $default = null)
                            {
                                if (!$this->has($key)) {
                                    return $default;
                                }

                                // values are serialized to behave like the other drivers:
                                // objects changed after set() don't change the cached value
                                return unserialize($this->items[$key]['value']);
                            }

                            public function set($key, $value, $ttl = null)
                            {
                                $this->items[$key] = [
                                    'value' => serialize($value),
                                    'expires' => ($ttl !== null && $ttl > 0) ? time() + $ttl : null,
                                ];

                                return true;
                            }

                            public function delete($key)
                            {
                                unset($this->items[$key]);

                                return true;
                            }

                            public function clear()
                            {
                                $this->items = [];

                                return true;
                            }

                            public function has($key)
                            {
                                if (!isset($this->items[$key])) {
                                    return false;
                                }

                                if ($this->items[$key]['expires'] !== null && time() > $this->items[$key]['expires']) {
                                    unset($this->items[$key]);

                                    return false;
                                }

                                return true;
                            }

                            public function incrementAtomic($key, $ttl, $by)
                            {
                                if (!$this->has($key) || !is_int(unserialize($this->items[$key]['value']))) {
                                    $this->set($key, 0, $ttl);
                                }

                                $value = unserialize($this->items[$key]['value']) + $by;
                                $this->items[$key]['value'] = serialize($value);

                                return $value;
                            }

                            public function clearPrefix($prefix)
                            {
                                foreach (array_keys($this->items) as $key) {
                                    if (str_starts_with($key, $prefix)) {
                                        unset($this->items[$key]);
                                    }
                                }

                                return true;
                            }
                        };

                    case 'filename':
                        if (!is_string($config) || $config === '') {
                            throw new \InvalidArgumentException(
                                'filename driver requires a directory path as second argument'
                            );
                        }

                        if (!is_dir($config) || !is_writable($config)) {
                            throw new \RuntimeException(
                                "Cache directory is not writable: $config"
                            );
                        }

                        return new class ($config, $allowedClasses, $gc) {
                            private $dir;

                            private $allowedClasses;

                            private $gc;

                            public function __construct($dir, $allowedClasses, $gc)
                            {
                                $this->dir = rtrim($dir, DIRECTORY_SEPARATOR);
                                $this->allowedClasses = $allowedClasses;
                                $this->gc = $gc;
                            }

                            public function get($key, $default = null)
                            {
                                $data = $this->read($key);

                                return is_null($data) ? $default : $data['value'];
                            }

                            public function set($key, $value, $ttl = null)
                            {
                                // the expiration comes first: collect() reads it without unserializing the value
                                $data = serialize([
                                    'expires' => ($ttl !== null && $ttl > 0) ? time() + $ttl : null,
                                    'value' => $value,
                                ]);

                                // written to a temporary file and renamed, so concurrent
                                // requests never read a partially written file
                                $temporary = tempnam($this->dir, 'tmp');

                                if (false === $temporary) {
                                    return false;
                                }

                                // tempnam() creates the file readable only by its owner
                                @chmod($temporary, 0666 & ~umask());

                                if (false === file_put_contents($temporary, $data) || !rename($temporary, $this->path($key))) {
                                    @unlink($temporary);

                                    return false;
                                }

                                if ($this->gc > 0 && 1 === mt_rand(1, $this->gc)) {
                                    $this->collect();
                                }

                                return true;
                            }

                            public function delete($key)
                            {
                                $file = $this->path($key);

                                return !file_exists($file) || unlink($file);
                            }

                            public function clear()
                            {
                                foreach (glob($this->dir.DIRECTORY_SEPARATOR.'*.cache') ?: [] as $file) {
                                    unlink($file);
                                }

                                return true;
                            }

                            public function has($key)
                            {
                                return !is_null($this->read($key));
                            }

                            public function clearPrefix($prefix)
                            {
                                foreach (glob($this->dir.DIRECTORY_SEPARATOR.rawurlencode($prefix).'*.cache') ?: [] as $file) {
                                    unlink($file);
                                }

                                return true;
                            }

                            /**
                             * Stored value and expiration, null when missing, expired or unreadable.
                             *
                             * @return array|null
                             */
                            /**
                             * The read and the write happen while a lock on a file of the directory is held,
                             * so processes using the same directory don't lose counts.
                             */
                            public function incrementAtomic($key, $ttl, $by)
                            {
                                $lock = @fopen($this->dir.DIRECTORY_SEPARATOR.'.increment.lock', 'c');

                                if (false === $lock) {
                                    return false;
                                }

                                if (!flock($lock, LOCK_EX)) {
                                    fclose($lock);

                                    return false;
                                }

                                $data = $this->read($key);
                                $current = !is_null($data) && is_int($data['value']);
                                $value = ($current ? $data['value'] : 0) + $by;

                                // the expiration is kept
                                $stored = $this->set($key, $value, $current ? ($data['expires'] === null ? null : max(1, $data['expires'] - time())) : $ttl);

                                flock($lock, LOCK_UN);
                                fclose($lock);

                                return $stored ? $value : false;
                            }

                            private function read($key)
                            {
                                return $this->load($this->path($key));
                            }

                            /**
                             * Remove the expired files, reading each of them removes it when expired.
                             */
                            private function collect()
                            {
                                foreach (glob($this->dir.DIRECTORY_SEPARATOR.'*.cache') ?: [] as $file) {
                                    // the files written by this version start with their expiration, only the beginning is read:
                                    // the others (and the ones not expired yet, that are left alone) are read as usual
                                    $head = @file_get_contents($file, false, null, 0, 64);

                                    if (is_string($head) && preg_match('/^a:2:\{s:7:"expires";(?:N|i:(\d+));s:5:"value";/', $head, $match)) {
                                        if (isset($match[1]) && time() > (int) $match[1]) {
                                            @unlink($file);
                                        }

                                        continue;
                                    }

                                    $this->load($file);
                                }
                            }

                            /**
                             * Stored value and expiration of a file, null when missing, expired or unreadable.
                             *
                             * @return array|null
                             */
                            private function load($file)
                            {
                                // the file can be removed by a concurrent request
                                $raw = file_exists($file) ? @file_get_contents($file) : false;
                                $data = false === $raw ? false : @unserialize($raw, ['allowed_classes' => $this->allowedClasses]);

                                if (!is_array($data) || !array_key_exists('expires', $data)) {
                                    return null;
                                }

                                if ($data['expires'] !== null && time() > $data['expires']) {
                                    @unlink($file);

                                    return null;
                                }

                                return $data;
                            }

                            private function path($key)
                            {
                                // the namespace separator ":" is not allowed in Windows file names
                                return $this->dir.DIRECTORY_SEPARATOR.rawurlencode($key).'.cache';
                            }
                        };

                    case 'database':
                        if (!($config instanceof \PDO)) {
                            throw new \InvalidArgumentException(
                                'database driver requires a PDO instance as second argument'
                            );
                        }

                        return new class ($config, $allowedClasses, $gc) {
                            private $gc;
                            private $pdo;
                            private $driver;
                            private $allowedClasses;

                            public function __construct(\PDO $pdo, $allowedClasses, $gc)
                            {
                                $this->gc = $gc;
                                $this->allowedClasses = $allowedClasses;
                                $this->pdo = $pdo;
                                $this->pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
                                $this->driver = $this->pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);
                                $this->pdo->exec(
                                    'CREATE TABLE IF NOT EXISTS crystal_cache ('
                                    .'cache_key VARCHAR(255) NOT NULL PRIMARY KEY,'
                                    // TEXT is limited to 64KB in MySQL
                                    .'cache_value '.('mysql' === $this->driver ? 'LONGTEXT' : 'TEXT').' NOT NULL,'
                                    .'expires_at INT DEFAULT NULL'
                                    .')'
                                );
                            }

                            public function get($key, $default = null)
                            {
                                $stmt = $this->pdo->prepare(
                                    'SELECT cache_value, expires_at FROM crystal_cache WHERE cache_key = ?'
                                );
                                $stmt->execute([$key]);
                                $row = $stmt->fetch(\PDO::FETCH_ASSOC);

                                if (!$row) {
                                    return $default;
                                }

                                if ($row['expires_at'] !== null && time() > (int) $row['expires_at']) {
                                    $this->delete($key);

                                    return $default;
                                }

                                return unserialize($this->decode($row['cache_value']), ['allowed_classes' => $this->allowedClasses]);
                            }

                            public function set($key, $value, $ttl = null)
                            {
                                if ($this->gc > 0 && 1 === mt_rand(1, $this->gc)) {
                                    $this->pdo->prepare('DELETE FROM crystal_cache WHERE expires_at < ?')->execute([time()]);
                                }

                                $expires = ($ttl !== null && $ttl > 0) ? time() + $ttl : null;
                                $params = [$key, $this->encode(serialize($value)), $expires];

                                switch ($this->driver) {
                                    case 'mysql':
                                    case 'sqlite':
                                        return $this->pdo
                                            ->prepare('REPLACE INTO crystal_cache (cache_key, cache_value, expires_at) VALUES (?, ?, ?)')
                                            ->execute($params);

                                    case 'pgsql':
                                        return $this->pdo
                                            ->prepare(
                                                'INSERT INTO crystal_cache (cache_key, cache_value, expires_at) VALUES (?, ?, ?) '
                                                .'ON CONFLICT (cache_key) DO UPDATE SET cache_value = EXCLUDED.cache_value, expires_at = EXCLUDED.expires_at'
                                            )
                                            ->execute($params);
                                }

                                // other databases: delete and insert in a transaction
                                $transaction = !$this->pdo->inTransaction() && $this->pdo->beginTransaction();

                                try {
                                    $this->delete($key);
                                    $this->pdo
                                        ->prepare('INSERT INTO crystal_cache (cache_key, cache_value, expires_at) VALUES (?, ?, ?)')
                                        ->execute($params);
                                } catch (\Exception $exception) {
                                    if ($transaction) {
                                        $this->pdo->rollBack();
                                    }

                                    throw $exception;
                                }

                                return !$transaction || $this->pdo->commit();
                            }

                            /**
                             * PostgreSQL TEXT columns can't contain NUL bytes, used by
                             * serialize() for private and protected properties.
                             */
                            private function encode($value)
                            {
                                return 'pgsql' === $this->driver ? base64_encode($value) : $value;
                            }

                            private function decode($value)
                            {
                                return 'pgsql' === $this->driver ? base64_decode($value) : $value;
                            }

                            public function delete($key)
                            {
                                $stmt = $this->pdo->prepare(
                                    'DELETE FROM crystal_cache WHERE cache_key = ?'
                                );

                                return $stmt->execute([$key]);
                            }

                            public function clear()
                            {
                                return $this->pdo->exec('DELETE FROM crystal_cache') !== false;
                            }

                            public function has($key)
                            {
                                $stmt = $this->pdo->prepare(
                                    'SELECT expires_at FROM crystal_cache WHERE cache_key = ?'
                                );
                                $stmt->execute([$key]);
                                $row = $stmt->fetch(\PDO::FETCH_ASSOC);

                                if (!$row) {
                                    return false;
                                }

                                if ($row['expires_at'] !== null && time() > (int) $row['expires_at']) {
                                    $this->delete($key);

                                    return false;
                                }

                                return true;
                            }

                            public function clearPrefix($prefix)
                            {
                                // SUBSTR instead of LIKE, "_" is a valid key character and a LIKE wildcard
                                $stmt = $this->pdo->prepare(
                                    'DELETE FROM crystal_cache WHERE SUBSTR(cache_key, 1, ?) = ?'
                                );

                                return $stmt->execute([strlen($prefix), $prefix]);
                            }
                        };

                    case 'memcached':
                        if (!extension_loaded('memcached')) {
                            throw new \RuntimeException('The memcached extension is not available');
                        }

                        if (!($config instanceof \Memcached)) {
                            throw new \InvalidArgumentException(
                                'memcached driver requires a Memcached instance as second argument'
                            );
                        }

                        return new class ($config) {
                            private $memcached;

                            public function __construct(\Memcached $memcached)
                            {
                                $this->memcached = $memcached;
                            }

                            public function get($key, $default = null)
                            {
                                $value = $this->memcached->get($this->key($key));

                                // false is both a valid value and the failure result
                                return $this->memcached->getResultCode() === \Memcached::RES_SUCCESS ? $value : $default;
                            }

                            public function set($key, $value, $ttl = null)
                            {
                                $expiration = 0;

                                if ($ttl !== null && $ttl > 0) {
                                    // memcached reads expirations longer than 30 days as Unix timestamps
                                    $expiration = $ttl > 2592000 ? time() + $ttl : $ttl;
                                }

                                return $this->memcached->set($this->key($key), $value, $expiration);
                            }

                            public function delete($key)
                            {
                                return $this->memcached->delete($this->key($key))
                                    || $this->memcached->getResultCode() === \Memcached::RES_NOTFOUND;
                            }

                            public function clear()
                            {
                                return $this->memcached->flush();
                            }

                            public function has($key)
                            {
                                $this->memcached->get($this->key($key));

                                return $this->memcached->getResultCode() === \Memcached::RES_SUCCESS;
                            }

                            public function incrementAtomic($key, $ttl, $by)
                            {
                                $expiration = 0;

                                if ($ttl !== null && $ttl > 0) {
                                    $expiration = $ttl > 2592000 ? time() + $ttl : $ttl;
                                }

                                $this->memcached->add($this->key($key), 0, $expiration);
                                $value = $by >= 0
                                    ? $this->memcached->increment($this->key($key), $by)
                                    : $this->memcached->decrement($this->key($key), -$by);

                                return is_int($value) ? $value : false;
                            }

                            /**
                             * Memcached can't list its keys, so namespaces are versioned:
                             * a new version makes the keys stored with the previous one
                             * unreachable, they're removed by memcached when memory is needed.
                             */
                            public function clearPrefix($prefix)
                            {
                                $namespaces = explode(':', rtrim($prefix, ':'));
                                $last = array_pop($namespaces);

                                return $this->memcached->set(
                                    $this->versioned($namespaces).$last.':',
                                    bin2hex(random_bytes(8))
                                );
                            }

                            /**
                             * Converts "a:b:key" to "a:{version of a}:b:{version of b}:key".
                             */
                            private function key($key)
                            {
                                $namespaces = explode(':', $key);
                                $name = array_pop($namespaces);

                                return $this->versioned($namespaces).$name;
                            }

                            private function versioned(array $namespaces)
                            {
                                $prefix = '';

                                foreach ($namespaces as $namespace) {
                                    // ends with ":", so it can't be a key of the namespace
                                    $versionKey = $prefix.$namespace.':';
                                    $version = $this->memcached->get($versionKey);

                                    if ($this->memcached->getResultCode() !== \Memcached::RES_SUCCESS) {
                                        $version = bin2hex(random_bytes(8));

                                        // add() fails when a concurrent request stored a version first
                                        if (!$this->memcached->add($versionKey, $version)) {
                                            $version = $this->memcached->get($versionKey);
                                        }
                                    }

                                    $prefix = $versionKey.$version.':';
                                }

                                return $prefix;
                            }
                        };

                    case 'redis':
                        if (!extension_loaded('redis')) {
                            throw new \RuntimeException('The redis extension is not available');
                        }

                        if (!($config instanceof \Redis)) {
                            throw new \InvalidArgumentException(
                                'redis driver requires a Redis instance as second argument'
                            );
                        }

                        return new class ($config, $allowedClasses) {
                            private $redis;

                            private $allowedClasses;

                            public function __construct(\Redis $redis, $allowedClasses)
                            {
                                $this->redis = $redis;
                                $this->allowedClasses = $allowedClasses;
                            }

                            public function get($key, $default = null)
                            {
                                $value = $this->redis->get($key);

                                if ($value === false) {
                                    return $default;
                                }

                                // counters of incrementAtomic() are plain integers, serialized values never are
                                if (preg_match('/^-?[0-9]+$/', $value)) {
                                    return (int) $value;
                                }

                                // values are always serialized strings
                                return unserialize($value, ['allowed_classes' => $this->allowedClasses]);
                            }

                            public function set($key, $value, $ttl = null)
                            {
                                if ($ttl !== null && $ttl > 0) {
                                    return $this->redis->setex($key, $ttl, serialize($value));
                                }

                                return $this->redis->set($key, serialize($value));
                            }

                            public function delete($key)
                            {
                                $this->redis->del($key);

                                return true;
                            }

                            public function clear()
                            {
                                return $this->redis->flushDB();
                            }

                            public function has($key)
                            {
                                // integer since phpredis 4.0, boolean before
                                return (bool) $this->redis->exists($key);
                            }

                            public function incrementAtomic($key, $ttl, $by)
                            {
                                $value = $this->redis->incrBy($key, $by);

                                // the expiration is set when the key has none, it isn't moved by the next increments
                                if (is_int($value) && $ttl !== null && $ttl > 0 && -1 === $this->redis->ttl($key)) {
                                    $this->redis->expire($key, $ttl);
                                }

                                return is_int($value) ? $value : false;
                            }

                            public function clearPrefix($prefix)
                            {
                                // keys and namespaces can't contain glob special characters
                                $iterator = null;

                                do {
                                    $keys = $this->redis->scan($iterator, $prefix.'*', 1000);

                                    if (!empty($keys)) {
                                        $this->redis->del($keys);
                                    }
                                } while ($iterator > 0);

                                return true;
                            }
                        };

                    case 'chain':
                        if (!is_array($config) || empty($config)) {
                            throw new \InvalidArgumentException(
                                'chain driver requires a non-empty array of drivers as second argument'
                            );
                        }

                        $drivers = [];

                        // each driver is a name, an object or a [name, config] pair
                        foreach ($config as $item) {
                            $drivers[] = is_array($item)
                                ? static::createDriver($item[0] ?? null, $item[1] ?? null, $options)
                                : static::createDriver($item, null, $options);
                        }

                        return new class ($drivers) {
                            private $drivers;

                            public function __construct(array $drivers)
                            {
                                $this->drivers = $drivers;
                            }

                            /**
                             * Returns the value from the first driver that has it and
                             * stores it in the previous (faster) drivers.
                             */
                            public function get($key, $default = null)
                            {
                                foreach ($this->drivers as $index => $driver) {
                                    $entry = $driver->get($key);

                                    if (!is_array($entry) || !array_key_exists('value', $entry) || !array_key_exists('expires', $entry)) {
                                        continue;
                                    }

                                    $ttl = null;

                                    if ($entry['expires'] !== null) {
                                        $ttl = $entry['expires'] - time();

                                        if ($ttl <= 0) {
                                            continue;
                                        }
                                    }

                                    for ($i = 0; $i < $index; $i++) {
                                        $this->drivers[$i]->set($key, $entry, $ttl);
                                    }

                                    return $entry['value'];
                                }

                                return $default;
                            }

                            /**
                             * Values are stored with their expiration timestamp, so the
                             * remaining time-to-live is known when copied by get().
                             */
                            public function set($key, $value, $ttl = null)
                            {
                                $entry = [
                                    'value' => $value,
                                    'expires' => ($ttl !== null && $ttl > 0) ? time() + $ttl : null,
                                ];
                                $success = true;

                                foreach ($this->drivers as $driver) {
                                    $success = $driver->set($key, $entry, $ttl) && $success;
                                }

                                return $success;
                            }

                            public function delete($key)
                            {
                                $success = true;

                                foreach ($this->drivers as $driver) {
                                    $success = $driver->delete($key) && $success;
                                }

                                return $success;
                            }

                            public function clear()
                            {
                                $success = true;

                                foreach ($this->drivers as $driver) {
                                    $success = $driver->clear() && $success;
                                }

                                return $success;
                            }

                            public function has($key)
                            {
                                return array_any($this->drivers, function ($driver) use ($key) {
                                    return $driver->has($key);
                                });
                            }

                            public function clearPrefix($prefix)
                            {
                                // checked before clearing, to not leave the drivers out of sync
                                foreach ($this->drivers as $driver) {
                                    if (!method_exists($driver, 'clearPrefix')) {
                                        throw new \RuntimeException('The cache driver does not support clearing a namespace');
                                    }
                                }

                                $success = true;

                                foreach ($this->drivers as $driver) {
                                    $success = $driver->clearPrefix($prefix) && $success;
                                }

                                return $success;
                            }
                        };

                    default:
                        throw new \InvalidArgumentException("Unknown cache driver: $driver");
                }
            }

            /**
             * Returns a cache instance whose keys are isolated in a sub namespace of
             * the current one, sharing the same driver.
             *
             *   $users = $cache->withNamespace('users');
             *   $admins = $users->withNamespace('admins'); // keys prefixed by "users:admins:"
             *
             * @param  string                    $namespace Namespace name, same rules as keys
             * @return object                    Namespaced cache instance
             * @throws \InvalidArgumentException If namespace is invalid
             */
            public function withNamespace($namespace)
            {
                if (!self::isValidKey($namespace)) {
                    throw new \InvalidArgumentException("Invalid namespace: $namespace");
                }

                $cache = clone $this;
                $cache->namespace .= $namespace.':';

                return $cache;
            }

            /**
             * Fetches a value from the cache by key.
             *
             * @param  string                    $key     Cache key
             * @param  mixed                     $default Value to return if key is not found
             * @return mixed                     Cached value or $default
             * @throws \InvalidArgumentException If key is invalid
             */
            public function get($key, $default = null)
            {
                if (!self::isValidKey($key)) {
                    throw new \InvalidArgumentException("Invalid key: $key");
                }

                if (!$this->listening('cache:hit') && !$this->listening('cache:miss')) {
                    return static::resolveDriver()->get($this->namespace.$key, $default);
                }

                // a default that can't be cached tells a missing key from a cached value equal to the default
                $missing = new \stdClass();
                $value = static::resolveDriver()->get($this->namespace.$key, $missing);

                if ($value === $missing) {
                    $this->emit('cache:miss', ['key' => $this->namespace.$key]);

                    return $default;
                }

                $this->emit('cache:hit', ['key' => $this->namespace.$key]);

                return $value;
            }

            /**
             * Returns the cached value of a key or, when it's missing, stores and
             * returns the result of the callback.
             *
             *   $stats = $cache->remember('stats', 300, function () { ... });
             *
             * @param  string                    $key      Cache key
             * @param  int|null                  $ttl      Time-to-live in seconds, forever when null
             * @param  callable                  $callback Function computing the value
             * @return mixed                     Cached or computed value
             * @throws \InvalidArgumentException If key is invalid
             */
            public function remember($key, $ttl, callable $callback)
            {
                // a default value that can't be cached, so null values are cached too
                $missing = new \stdClass();
                $value = $this->get($key, $missing);

                if ($value !== $missing) {
                    return $value;
                }

                $value = $callback();
                $this->set($key, $value, $ttl);

                return $value;
            }

            /**
             * Stores a value in the cache under the given key.
             *
             * @param  string                    $key   Cache key
             * @param  mixed                     $value Value to store
             * @param  int|null                  $ttl   Time-to-live in seconds (optional)
             * @return bool                      Success
             * @throws \InvalidArgumentException If key is invalid
             */
            public function set($key, $value, $ttl = null)
            {
                if (!self::isValidKey($key)) {
                    throw new \InvalidArgumentException("Invalid key: $key");
                }

                $done = static::resolveDriver()->set($this->namespace.$key, $value, $ttl);

                $this->emit('cache:written', ['key' => $this->namespace.$key, 'ttl' => $ttl, 'success' => (bool) $done]);

                return $done;
            }

            /**
             * Deletes a value from the cache by key.
             *
             * @param  string                    $key Cache key
             * @return bool                      Success
             * @throws \InvalidArgumentException If key is invalid
             */
            public function delete($key)
            {
                if (!self::isValidKey($key)) {
                    throw new \InvalidArgumentException("Invalid key: $key");
                }

                $done = static::resolveDriver()->delete($this->namespace.$key);

                $this->emit('cache:deleted', ['key' => $this->namespace.$key]);

                return $done;
            }

            /**
             * Whether the driver can increment a counter without losing counts when requests run at the same time:
             * APCu, array, filename, memcached and redis can, the database and chain drivers and the custom ones can't.
             */
            public function canIncrement(): bool
            {
                return method_exists(static::resolveDriver(), 'incrementAtomic');
            }

            /**
             * Adds a number to a counter, a missing one starts from 0. Concurrent requests don't lose counts.
             *
             * The time-to-live is set when the counter is created, the next increments don't move it.
             *
             * @param  string                    $key Cache key
             * @param  int|null                  $ttl Time-to-live in seconds of a new counter, forever when null
             * @param  int                       $by  Number to add, negative to subtract
             * @return int|null                  The new value, null when the driver can't do it (see canIncrement())
             * @throws \InvalidArgumentException If key is invalid
             */
            public function increment($key, $ttl = null, int $by = 1)
            {
                if (!self::isValidKey($key)) {
                    throw new \InvalidArgumentException("Invalid key: $key");
                }

                if (!$this->canIncrement()) {
                    return null;
                }

                $value = static::resolveDriver()->incrementAtomic($this->namespace.$key, $ttl, $by);

                return is_int($value) ? $value : null;
            }

            /**
             * Clears the entire cache or, for a namespaced instance, only the keys of
             * the namespace and of its sub namespaces.
             *
             * @return bool              Success
             * @throws \RuntimeException If the driver can't clear a namespace
             */
            public function clear()
            {
                $driver = static::resolveDriver();

                if ($this->namespace !== '' && !method_exists($driver, 'clearPrefix')) {
                    throw new \RuntimeException('The cache driver does not support clearing a namespace');
                }

                $done = $this->namespace === '' ? $driver->clear() : $driver->clearPrefix($this->namespace);

                $this->emit('cache:cleared', ['namespace' => $this->namespace]);

                return $done;
            }

            /**
             * Fetches multiple values from the cache.
             *
             * @param  iterable                  $keys    List of cache keys
             * @param  mixed                     $default Value to return for missing keys
             * @return array                     Associative array of key => value
             * @throws \InvalidArgumentException If keys is not iterable
             */
            public function getMultiple($keys, $default = null)
            {
                if (!is_iterable($keys)) {
                    throw new \InvalidArgumentException('Keys must be iterable');
                }
                $result = [];

                foreach ($keys as $key) {
                    $result[$key] = $this->get($key, $default);
                }

                return $result;
            }

            /**
             * Stores multiple key-value pairs in the cache.
             *
             * @param  iterable                  $values Associative array of key => value
             * @param  int|null                  $ttl    Time-to-live in seconds (optional)
             * @return bool                      Success
             * @throws \InvalidArgumentException If values is not iterable
             */
            public function setMultiple($values, $ttl = null)
            {
                if (!is_iterable($values)) {
                    throw new \InvalidArgumentException('Values must be iterable');
                }
                $success = true;

                foreach ($values as $key => $value) {
                    // every value is stored, even after a failure
                    $success = $this->set($key, $value, $ttl) && $success;
                }

                return $success;
            }

            /**
             * Deletes multiple values from the cache.
             *
             * @param  iterable                  $keys List of cache keys
             * @return bool                      Success
             * @throws \InvalidArgumentException If keys is not iterable
             */
            public function deleteMultiple($keys)
            {
                if (!is_iterable($keys)) {
                    throw new \InvalidArgumentException('Keys must be iterable');
                }
                $success = true;

                foreach ($keys as $key) {
                    // every key is deleted, even after a failure
                    $success = $this->delete($key) && $success;
                }

                return $success;
            }

            /**
             * Checks if a cache key exists.
             *
             * @param  string                    $key Cache key
             * @return bool                      True if key exists
             * @throws \InvalidArgumentException If key is invalid
             */
            public function has($key)
            {
                if (!self::isValidKey($key)) {
                    throw new \InvalidArgumentException("Invalid key: $key");
                }

                return static::resolveDriver()->has($this->namespace.$key);
            }

            /**
             * Returns the active driver, lazily initialising APCu if none has been set.
             *
             * @return object
             */
            private static function resolveDriver()
            {
                if (static::$driver === null) {
                    static::setDriver('apcu');
                }

                return static::$driver;
            }

            /**
             * Validates a cache key.
             *
             * @param  string $key Cache key
             * @return bool   True if valid
             */
            private static function isValidKey($key)
            {
                return is_string($key) && $key !== '' && preg_match('/^[A-Za-z0-9_.-]+$/', $key);
            }

            /**
             * Whether an event of the service has listeners.
             */
            private function listening(string $name): bool
            {
                $listener = $this->deps['listener'] ?? null;

                return is_object($listener) && method_exists($listener, 'listening') && $listener->listening($name);
            }

            /**
             * Dispatch an event of the service, when the listener service can do it.
             */
            private function emit(string $name, array $data = [])
            {
                $listener = $this->deps['listener'] ?? null;

                if (is_object($listener) && method_exists($listener, 'emit')) {
                    $listener->emit($name, $data);
                }
            }
        };

        /**
         * Command line scripts, enabled by `enable()`.
         *
         * When enabled, the callbacks of the command line:
         * - receive the arguments of the script without the options (like `--force`
         *   or `--limit=10`), which are read with `option()`
         * - receive the services as parameters, like the route callbacks
         *
         * Callbacks defined before `enable()` receive the arguments as they are.
         */
        $deps['cli'] = new class ($deps) {
            /**
             * Dynamic set of dependencies, used to inject the services.
             *
             * @var array
             */
            private $deps;

            /**
             * @var bool
             */
            private $enabled = false;

            /**
             * @param array $deps Dynamic set of dependencies
             */
            public function __construct(array &$deps = [])
            {
                $this->deps = &$deps;
            }

            public function enable(bool $enabled = true)
            {
                $this->enabled = $enabled;
            }

            public function isEnabled(): bool
            {
                return $this->enabled;
            }

            /**
             * Arguments of the script, without the script name and the options.
             *
             * @return string[]
             */
            public function arguments(): array
            {
                return $this->parse()[0];
            }

            /**
             * Options of the script: `--name` is true, `--name=value` is the value.
             */
            public function options(): array
            {
                return $this->parse()[1];
            }

            /**
             * @param string $name    Name of the option, without the dashes
             * @param mixed  $default Value returned when the option is missing
             *
             * @return mixed
             */
            public function option(string $name, $default = null)
            {
                return $this->options()[$name] ?? $default;
            }

            /**
             * Invoke a callback with the arguments of the script, the parameters
             * without an argument receive the service with the same name or, for
             * classes, an instance made by the container.
             *
             * @param callable $callback Callback of the command line
             *
             * @throws ArgumentCountError When a required parameter is neither an argument nor a service
             *
             * @return mixed
             */
            public function invoke(callable $callback)
            {
                $arguments = $this->arguments();
                $values = [];

                if ((is_string($callback) && function_exists($callback)) || $callback instanceof Closure) {
                    $reflector = new ReflectionFunction($callback);
                } elseif (is_array($callback)) {
                    $reflector = new ReflectionMethod($callback[0], $callback[1]);
                } elseif (is_object($callback)) {
                    $reflector = new ReflectionMethod($callback, '__invoke');
                } else {
                    // "Class::method", the single argument form is deprecated since PHP 8.4
                    $reflector = new ReflectionMethod(...explode('::', $callback, 2));
                }

                foreach ($reflector->getParameters() as $position => $parameter) {
                    if ($parameter->isVariadic()) {
                        break;
                    }

                    if (array_key_exists($position, $arguments)) {
                        $values[] = $arguments[$position];

                        continue;
                    }

                    $value = $this->service($parameter);

                    if (!is_null($value)) {
                        $values[] = $value;
                    } elseif ($parameter->isDefaultValueAvailable()) {
                        // the next parameters can still be injected
                        $values[] = $parameter->getDefaultValue();
                    } elseif (!$parameter->isOptional() && class_exists('ArgumentCountError')) {
                        throw new ArgumentCountError(sprintf(
                            'Too few arguments to the command line callback: $%s is neither an argument of the script nor a service.',
                            $parameter->name
                        ));
                    } else {
                        break;
                    }
                }

                // arguments without a parameter are passed too, like func_get_args() expects
                return call_user_func_array($callback, array_merge($values, array_slice($arguments, count($values))));
            }

            /**
             * Service for a parameter, null when there's none: only objects are
             * injected, factories with required arguments and settings aren't.
             *
             * @return null|object
             */
            private function service(ReflectionParameter $parameter)
            {
                $name = $parameter->name;
                $container = $this->deps['container'] ?? null;
                $container = is_object($container) && method_exists($container, 'has') && method_exists($container, 'get') ? $container : null;
                $value = null;

                if (array_key_exists($name, $this->deps)) {
                    $value = $this->deps[$name];

                    if ($value instanceof Closure) {
                        if ((new ReflectionFunction($value))->getNumberOfRequiredParameters() > 0) {
                            return null;
                        }

                        $value = is_null($container) ? $value() : $container->get($name);
                    } elseif (!is_object($value) || is_callable($value)) {
                        return null;
                    }
                } elseif (!is_null($container) && $container->has($name)) {
                    $value = $container->get($name);
                }

                $type = $parameter->getType();
                $class = is_null($type) || (method_exists($type, 'isBuiltin') && $type->isBuiltin())
                    ? ''
                    : (method_exists($type, 'getName') ? $type->getName() : (string) $type);

                if (!is_object($value) && '' !== $class && !is_null($container) && method_exists($container, 'make')) {
                    if ($container->has($class) || class_exists($class)) {
                        $value = $container->make($class);
                    }
                }

                return is_object($value) ? $value : null;
            }

            /**
             * Split the arguments of the script from the options, arguments after
             * `--` and starting with a single dash (like `-5`) aren't options.
             *
             * @return array [arguments, options]
             */
            private function parse(): array
            {
                $arguments = [];
                $options = [];
                $ended = false;

                foreach (array_slice($GLOBALS['argv'] ?? [], 1) as $argument) {
                    if ($ended || !str_starts_with($argument, '--')) {
                        $arguments[] = $argument;
                    } elseif ('--' === $argument) {
                        $ended = true;
                    } else {
                        // repeated options keep the last value
                        $option = explode('=', substr($argument, 2), 2);
                        $options[$option[0]] = $option[1] ?? true;
                    }
                }

                return [$arguments, $options];
            }
        };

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

        /**
         * Exposes a configuration object via $deps['config'] supporting:
         * - load, get, set, has, all (keys use the dot notation, e.g. "database.host")
         * - loadEnv, env (environment variables and .env files)
         *
         * Configuration sources: arrays, .php (returning an array), .json and .ini files.
         *
         * @see https://www.php.net/manual/en/function.getenv.php
         * @see https://www.php.net/manual/en/function.parse-ini-file.php
         */
        $deps['config'] = new class () {
            /**
             * Loaded configuration values.
             *
             * @var array
             */
            private $values = [];

            /**
             * Load configuration values, merged recursively into the existing ones.
             *
             * Associative arrays are merged key by key, lists and scalars are replaced.
             *
             * @param  array|string              $source Configuration array or file path (.php, .json, .ini)
             * @throws \InvalidArgumentException If the file type is unsupported or doesn't contain an array
             * @throws \RuntimeException         If the file is not readable or can't be parsed
             */
            public function load($source)
            {
                if (is_string($source)) {
                    $source = $this->read($source);
                }

                if (!is_array($source)) {
                    throw new \InvalidArgumentException('Configuration source must be an array or a file path');
                }

                $this->values = $this->merge($this->values, $source);
            }

            /**
             * Retrieve a configuration value.
             *
             * @param  string $key     Dot notation key (e.g. "database.host")
             * @param  mixed  $default Value returned when the key doesn't exist
             * @return mixed
             */
            public function get($key, $default = null)
            {
                $value = $this->values;

                foreach (explode('.', $key) as $segment) {
                    if (!is_array($value) || !array_key_exists($segment, $value)) {
                        return $default;
                    }

                    $value = $value[$segment];
                }

                return $value;
            }

            /**
             * Store a configuration value, intermediate levels are created when missing.
             *
             * @param string $key   Dot notation key (e.g. "database.host")
             * @param mixed  $value Value to store
             */
            public function set($key, $value)
            {
                $target = &$this->values;

                foreach (explode('.', $key) as $segment) {
                    if (!isset($target[$segment]) || !is_array($target[$segment])) {
                        $target[$segment] = [];
                    }

                    $target = &$target[$segment];
                }

                $target = $value;
            }

            /**
             * Check if a configuration value exists (null values included).
             *
             * @param  string $key Dot notation key (e.g. "database.host")
             * @return bool
             */
            public function has($key)
            {
                // a new object is identical only to itself, so it is a safe "missing" marker
                $missing = new \stdClass();

                return $this->get($key, $missing) !== $missing;
            }

            /**
             * Retrieve every configuration value.
             *
             * @return array
             */
            public function all()
            {
                return $this->values;
            }

            /**
             * Load environment variables from a .env file.
             *
             * Supported syntax:
             *   # comment
             *   NAME=value               # inline comment (only when preceded by a space)
             *   export NAME=value
             *   NAME='literal $value'    — no escapes nor interpolation
             *   NAME="line\nbreak ${X}"  — escapes (\n \r \t \" \\ \$) and interpolation,
             *                              the value can span multiple lines
             *   NAME=${X}/path           — interpolation in unquoted values too
             *
             * Variables already defined in the environment are kept unless `$overwrite` is true.
             * Values are exposed through getenv(), $_ENV and $_SERVER.
             *
             * @param  string                    $path      Path of the .env file
             * @param  bool                      $overwrite Replace variables already defined
             * @return array                     Variables defined by the file
             * @throws \InvalidArgumentException If the file contains an invalid line
             * @throws \RuntimeException         If the file is not readable
             */
            public function loadEnv($path, $overwrite = false)
            {
                if (!is_file($path) || !is_readable($path)) {
                    throw new \RuntimeException('Environment file not readable: '.$path);
                }

                $lines = preg_split('/\r\n|\r|\n/', file_get_contents($path));
                $count = count($lines);
                $defined = [];

                for ($i = 0; $i < $count; ++$i) {
                    $number = $i + 1;
                    $line = trim($lines[$i]);

                    if ('' === $line || '#' === $line[0]) {
                        continue;
                    }

                    if (!preg_match('/^(?:export\s+)?([A-Za-z_][A-Za-z0-9_.]*)\s*=\s*(.*)$/', $line, $match)) {
                        throw new \InvalidArgumentException(sprintf('Invalid line %d in %s', $number, $path));
                    }

                    $name = $match[1];
                    $raw = $match[2];
                    $quote = '' !== $raw && ('"' === $raw[0] || "'" === $raw[0]) ? $raw[0] : null;

                    if (null === $quote) {
                        // inline comments require a leading whitespace, so "a#b" is a valid value
                        $value = $this->interpolate(trim(preg_replace('/\s+#.*$/', '', $raw)), $defined);
                    } else {
                        $pattern = '"' === $quote
                            ? '/^"((?:[^"\\\\]|\\\\.)*)"\s*(?:#.*)?$/s'
                            : "/^'([^']*)'\\s*(?:#.*)?$/s";

                        // quoted values can span multiple lines until the closing quote
                        while (!preg_match($pattern, $raw, $quoted)) {
                            if (++$i >= $count) {
                                throw new \InvalidArgumentException(
                                    sprintf('Unclosed quote at line %d in %s', $number, $path)
                                );
                            }

                            $raw .= "\n".rtrim($lines[$i]);
                        }

                        $value = '"' === $quote
                            ? $this->interpolate($quoted[1], $defined, true)
                            : $quoted[1];
                    }

                    if (!$overwrite && false !== $this->lookup($name, [])) {
                        $defined[$name] = $this->lookup($name, []);

                        continue;
                    }

                    $defined[$name] = $value;

                    putenv($name.'='.$value);
                    $_ENV[$name] = $value;
                    $_SERVER[$name] = $value;
                }

                return $defined;
            }

            /**
             * Retrieve an environment variable.
             *
             * The strings "true", "false", "null" and "empty" (case insensitive,
             * optionally wrapped in parentheses) are converted to true, false, null and "".
             *
             * @param  string $name    Variable name
             * @param  mixed  $default Value returned when the variable is not defined
             * @return mixed
             */
            public function env($name, $default = null)
            {
                $value = $this->lookup($name, []);

                if (false === $value) {
                    return $default;
                }

                switch (strtolower(trim($value, '()'))) {
                    case 'true':
                        return true;

                    case 'false':
                        return false;

                    case 'null':
                        return null;

                    case 'empty':
                        return '';
                }

                return $value;
            }

            /**
             * Find a variable among the given ones and the environment.
             *
             * @param  string       $name    Variable name
             * @param  array        $defined Variables defined by the file being loaded
             * @return string|false
             */
            private function lookup($name, array $defined)
            {
                if (array_key_exists($name, $defined)) {
                    return $defined[$name];
                }

                // $_ENV is empty when variables_order doesn't contain "E"
                if (isset($_ENV[$name]) && is_string($_ENV[$name])) {
                    return $_ENV[$name];
                }

                if (isset($_SERVER[$name]) && is_string($_SERVER[$name])) {
                    return $_SERVER[$name];
                }

                return getenv($name);
            }

            /**
             * Replace ${NAME} references and, for double quoted values, escape sequences.
             *
             * @param  string $value   Raw value
             * @param  array  $defined Variables defined by the file being loaded
             * @param  bool   $escapes Whether escape sequences have to be converted
             * @return string
             */
            private function interpolate($value, array $defined, $escapes = false)
            {
                $pattern = $escapes
                    ? '/\\\\(.)|\$\{([A-Za-z_][A-Za-z0-9_.]*)\}/s'
                    : '/()\$\{([A-Za-z_][A-Za-z0-9_.]*)\}/';

                return preg_replace_callback($pattern, function ($match) use ($defined) {
                    if (isset($match[2]) && '' !== $match[2]) {
                        $found = $this->lookup($match[2], $defined);

                        return false === $found ? '' : $found;
                    }

                    $map = ['n' => "\n", 'r' => "\r", 't' => "\t"];

                    // unknown sequences (e.g. \" \\ \$) are replaced by the escaped character
                    return $map[$match[1]] ?? $match[1];
                }, $value);
            }

            /**
             * Parse a configuration file.
             *
             * @param  string                    $path File path
             * @return array
             * @throws \InvalidArgumentException If the file type is unsupported or doesn't contain an array
             * @throws \RuntimeException         If the file is not readable or can't be parsed
             */
            private function read($path)
            {
                if (!is_file($path) || !is_readable($path)) {
                    throw new \RuntimeException('Configuration file not readable: '.$path);
                }

                switch (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
                    case 'php':
                        $values = (static function () use ($path) {
                            return require $path;
                        })();

                        break;

                    case 'json':
                        $values = json_decode(file_get_contents($path), true);

                        if (JSON_ERROR_NONE !== json_last_error()) {
                            throw new \RuntimeException(
                                sprintf('Invalid JSON in %s: %s', $path, json_last_error_msg())
                            );
                        }

                        break;

                    case 'ini':
                        $values = @parse_ini_file($path, true, INI_SCANNER_TYPED);

                        if (false === $values) {
                            throw new \RuntimeException('Invalid INI file: '.$path);
                        }

                        break;

                    default:
                        throw new \InvalidArgumentException('Unsupported configuration file: '.$path);
                }

                if (!is_array($values)) {
                    throw new \InvalidArgumentException('Configuration file must contain an array: '.$path);
                }

                return $values;
            }

            /**
             * Merge configuration arrays recursively.
             *
             * @param  array $base     Current values
             * @param  array $override New values
             * @return array
             */
            private function merge(array $base, array $override)
            {
                foreach ($override as $key => $value) {
                    if (
                        is_array($value) && !array_is_list($value) &&
                        isset($base[$key]) && is_array($base[$key]) && !array_is_list($base[$key])
                    ) {
                        $value = $this->merge($base[$key], $value);
                    }

                    $base[$key] = $value;
                }

                return $base;
            }
        };

        /**
         * Simple container implementation based on PSR-11,
         * implemented without breaking crystal rules.
         *
         * @link https://www.php-fig.org/psr/psr-11/
         */
        $deps['container'] = $deps['container'] ?? new class ($deps) {
            /**
             * @var array
             */
            private static $deps = [];

            /**
             * @var string[]
             */
            private static $aliases = [];

            /**
             * @param array $deps Dynamic set of dependencies.
             */
            public function __construct(array &$deps = [])
            {
                static::$deps = & $deps;
            }

            /**
             * Finds an entry of the container by its identifier and returns it.
             *
             * @param string $id   Identifier of the entry to look for.
             * @param mixed  $args Optional arguments for the service factory.
             *
             * @throws Exception No entry was found for **this** identifier.
             *
             * @return mixed Entry.
             */
            public function get(string $id, ...$args)
            {
                if (!$this->has($id)) {
                    // the closest identifier, like "database" for "databse", short
                    // identifiers would be similar to too many entries
                    $suggestion = null;
                    $distance = 3;

                    foreach (array_merge(array_keys(static::$deps), array_keys(static::$aliases)) as $candidate) {
                        $candidateDistance = is_string($candidate) && strlen($candidate) <= 255 && strlen($id) <= 255
                            ? levenshtein(strtolower($id), strtolower($candidate))
                            : -1;

                        if ($candidateDistance >= 0 && $candidateDistance < $distance && $candidateDistance * 2 < strlen($id)) {
                            $suggestion = $candidate;
                            $distance = $candidateDistance;
                        }
                    }

                    throw new Exception(is_null($suggestion)
                        ? sprintf('Entry "%s" not found.', $id)
                        : sprintf('Entry "%s" not found, did you mean "%s"?', $id, $suggestion));
                }

                if (isset(static::$aliases[$id])) {
                    $id = static::$aliases[$id];
                }

                $service = static::$deps[$id];

                return is_callable($service)
                    ? call_user_func_array($service, $args)
                    : $service;
            }

            /**
             * Returns true if the container can return an entry for the given identifier.
             * Returns false otherwise.
             *
             * `has($id)` returning true does not mean that `get($id)` will not throw an exception.
             * It does however mean that `get($id)` will not throw a `NotFoundExceptionInterface`.
             *
             * @param string $id Identifier of the entry to look for.
             *
             * @return bool
             */
            public function has(string $id): bool
            {
                return isset(static::$deps[$id]) || isset(static::$aliases[$id]);
            }

            public function set(string $id, $value)
            {
                static::$deps[$id] = $value;
            }

            /**
             * Define a service created on first use, then shared: every call returns
             * the same instance.
             *
             * @param string   $id      Identifier of the service.
             * @param callable $factory Function creating the service.
             */
            public function share(string $id, callable $factory)
            {
                $created = false;
                $instance = null;

                $this->set($id, function () use ($factory, &$created, &$instance) {
                    if (!$created) {
                        $instance = $factory();
                        $created = true;
                    }

                    return $instance;
                });
            }

            public function alias(string $alias, string $id)
            {
                static::$aliases[$alias] = $id;
            }

            public function make(string $fqcn, ...$args)
            {
                if (isset(static::$aliases[$fqcn])) {
                    $fqcn = static::$aliases[$fqcn];
                }

                if ($this->has($fqcn)) {
                    return $this->get($fqcn, ...$args);
                }

                if (!class_exists($fqcn)) {
                    throw new Exception(sprintf('Class "%s" does not exist.', $fqcn));
                }

                $reflectionClass = new ReflectionClass($fqcn);
                $constructor = $reflectionClass->getConstructor();

                if (empty($constructor)) {
                    return static::$deps[$fqcn] = $reflectionClass->newInstance();
                }

                $parameters = $constructor->getParameters();

                if (empty($parameters)) {
                    return static::$deps[$fqcn] = $reflectionClass->newInstance();
                }

                $resolvedParams = [];

                foreach ($parameters as $parameter) {
                    $type = $parameter->getType();
                    $type = is_null($type) ? '' : (method_exists($type, 'getName') ? $type->getName() : (string) $type);

                    $name = $parameter->name;

                    if (isset($args[$name])) {
                        $resolvedParams[] = $args[$name];

                        continue;
                    }

                    if ('' !== $type && ($this->has($type) || class_exists($type))) {
                        $resolvedParams[] = $this->make($type);

                        continue;
                    }

                    // the default value keeps the next arguments in their position
                    if ($parameter->isDefaultValueAvailable()) {
                        $resolvedParams[] = $parameter->getDefaultValue();
                    }
                }

                return static::$deps[$fqcn] = $reflectionClass->newInstanceArgs($resolvedParams);
            }
        };

        /**
         * Cross-Origin Resource Sharing, enabled by `enable()`.
         *
         * When enabled, the CORS headers are sent with every response of the
         * requests coming from an allowed origin, error responses included.
         * OPTIONS requests matching only the path of routes, like the preflight
         * requests, are answered by the router (see `router->options()`).
         *
         * @link https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
         */
        $deps['cors'] = new class ($deps) {
            /**
             * Dynamic set of dependencies, used to retrieve the request service.
             *
             * @var array
             */
            private $deps;

            /**
             * @var bool
             */
            private $enabled = false;

            /**
             * Options, see `enable()`.
             *
             * @var array
             */
            private $options = [
                'origins' => [],
                'methods' => [],
                'headers' => [],
                'expose' => [],
                'credentials' => false,
                'max_age' => 0,
                'paths' => '.*',
            ];

            /**
             * @param array $deps Dynamic set of dependencies.
             */
            public function __construct(array &$deps = [])
            {
                $this->deps = &$deps;
            }

            /**
             * Enable the CORS headers.
             *
             * Options:
             * - origins: allowed origins, like `https://example.com`, `https://*.example.com` or `*`
             * - methods: allowed methods, the requested one when empty
             * - headers: allowed request headers, the requested ones when empty
             * - expose: response headers readable by the client
             * - credentials: allow cookies and the `Authorization` header
             * - max_age: seconds the preflight response can be cached, 0 to not send it
             * - paths: regular expression of the paths, relative to the base path like the routes
             *
             * @throws InvalidArgumentException For unknown options
             */
            public function enable(array $options = [])
            {
                $unknown = array_diff_key($options, $this->options);

                if (!empty($unknown)) {
                    throw new InvalidArgumentException(sprintf('Unknown CORS options: %s.', implode(', ', array_keys($unknown))));
                }

                $this->options = $options + $this->options;
                $this->enabled = true;

                // headers sent with any response, including the ones of the errors service
                if (!empty($_SERVER['REQUEST_URI']) && !headers_sent()) {
                    foreach ($this->headers() as $name => $value) {
                        header($name.': '.$value);
                    }
                }
            }

            public function isEnabled(): bool
            {
                return $this->enabled;
            }

            /**
             * Whether the request is a preflight request.
             */
            public function isPreflight(): bool
            {
                $request = $this->service('request');

                return 'OPTIONS' === $request->method()
                    && !is_null($request->header('Origin'))
                    && !is_null($request->header('Access-Control-Request-Method'));
            }

            /**
             * CORS headers of the request, empty when CORS isn't enabled or the origin isn't allowed.
             *
             * @return string[] Name => value
             */
            public function headers(): array
            {
                $request = $this->service('request');
                $origin = $request->header('Origin');

                if (!$this->enabled || is_null($origin) || !$this->matchesPath($request->path())) {
                    return [];
                }

                $any = in_array('*', $this->options['origins'], true);

                if (!$any && !$this->allows($origin)) {
                    return [];
                }

                $vary = [];

                // the wildcard can't be used with credentials
                if ($any && !$this->options['credentials']) {
                    $headers = ['Access-Control-Allow-Origin' => '*'];
                } else {
                    $headers = ['Access-Control-Allow-Origin' => $origin];
                    $vary[] = 'Origin';
                }

                if ($this->options['credentials']) {
                    $headers['Access-Control-Allow-Credentials'] = 'true';
                }

                if (!$this->isPreflight()) {
                    if (!empty($this->options['expose'])) {
                        $headers['Access-Control-Expose-Headers'] = implode(', ', $this->options['expose']);
                    }
                } else {
                    if (!empty($this->options['methods'])) {
                        $headers['Access-Control-Allow-Methods'] = implode(', ', array_map('strtoupper', $this->options['methods']));
                    } else {
                        $headers['Access-Control-Allow-Methods'] = strtoupper($request->header('Access-Control-Request-Method'));
                        $vary[] = 'Access-Control-Request-Method';
                    }

                    if (!empty($this->options['headers'])) {
                        $headers['Access-Control-Allow-Headers'] = implode(', ', $this->options['headers']);
                    } elseif ('' !== (string) $request->header('Access-Control-Request-Headers', '')) {
                        $headers['Access-Control-Allow-Headers'] = $request->header('Access-Control-Request-Headers');
                        $vary[] = 'Access-Control-Request-Headers';
                    }

                    if ($this->options['max_age'] > 0) {
                        $headers['Access-Control-Max-Age'] = (string) $this->options['max_age'];
                    }
                }

                if (!empty($vary)) {
                    $headers['Vary'] = implode(', ', $vary);
                }

                return $headers;
            }

            /**
             * Whether the origin is allowed, `*` matches one or more labels of the host.
             */
            private function allows(string $origin): bool
            {
                return array_any($this->options['origins'], function ($allowed) use ($origin) {
                    $pattern = str_replace('\*', '[a-z0-9-]+(?:\.[a-z0-9-]+)*', preg_quote(rtrim($allowed, '/'), '#'));

                    return 1 === preg_match('#^'.$pattern.'$#i', $origin);
                });
            }

            private function matchesPath(string $path): bool
            {
                $base = empty($_SERVER['REQUEST_URI']) ? '' : quotemeta(rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\'));

                return (bool) preg_match('#^'.$base.$this->options['paths'].'$#', $path);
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

        /**
         * Cross-Site Request Forgery protection, using a random token stored in the session.
         *
         * The token is read from the `_token` field of the request body or
         * from the `X-CSRF-Token` header.
         *
         * @link https://owasp.org/www-community/attacks/csrf
         */
        $deps['csrf'] = new class ($deps) {
            /**
             * Dynamic set of dependencies, used to retrieve the session and auth services.
             *
             * @var array
             */
            private $deps;

            /**
             * Key used to store the token in the session.
             *
             * @var string
             */
            private $sessionKey = 'crystal_csrf';

            /**
             * Name of the form field containing the token.
             *
             * @var string
             */
            private $fieldName = '_token';

            /**
             * @param array $deps Dynamic set of dependencies.
             */
            public function __construct(array &$deps = [])
            {
                $this->deps = &$deps;
            }

            /**
             * Change the name of the form field containing the token.
             */
            public function setFieldName(string $name)
            {
                $this->fieldName = $name;
            }

            /**
             * Current token, generated when missing.
             */
            public function token(): string
            {
                $token = $this->service('session')->get($this->sessionKey);

                return is_string($token) ? $token : $this->regenerate();
            }

            /**
             * Replace the current token, it's done on login and logout too.
             */
            public function regenerate(): string
            {
                $token = bin2hex(random_bytes(32));
                $this->service('session')->set($this->sessionKey, $token);

                return $token;
            }

            /**
             * Hidden form field containing the token.
             */
            public function field(): string
            {
                return sprintf(
                    '<input type="hidden" name="%s" value="%s">',
                    htmlspecialchars($this->fieldName, ENT_QUOTES),
                    $this->token()
                );
            }

            /**
             * Compare the token with the one stored in the session.
             *
             * @param string|null $token By default it's read from the request
             */
            public function check($token = null): bool
            {
                if (is_null($token)) {
                    $token = $_POST[$this->fieldName] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
                }

                $expected = $this->service('session')->get($this->sessionKey);

                return is_string($token) && is_string($expected) && hash_equals($expected, $token);
            }

            /**
             * Wrap a route callback, it's invoked only when the token is valid.
             *
             * Safe methods (GET, HEAD, OPTIONS) and requests authenticated by a
             * bearer token aren't checked.
             * Without `$onFail` the response status code is set to 403.
             *
             * @param callable      $callback Route callback
             * @param callable|null $onFail   Callback invoked when the token isn't valid
             *
             * @return callable
             */
            public function protect(callable $callback, $onFail = null)
            {
                assert(is_null($onFail) || is_callable($onFail));

                return new class ($this, $callback, $onFail) {
                    private $csrf;
                    private $callback;
                    private $onFail;

                    public function __construct($csrf, callable $callback, $onFail)
                    {
                        $this->csrf = $csrf;
                        $this->callback = $callback;
                        $this->onFail = $onFail;
                    }

                    public function __invoke(...$args)
                    {
                        if ($this->csrf->skip() || $this->csrf->check()) {
                            return call_user_func_array($this->callback, $args);
                        }

                        if (!is_null($this->onFail)) {
                            return call_user_func_array($this->onFail, $args);
                        }

                        http_response_code(403);
                    }

                    /**
                     * Wrapped callback, used by the router to read the parameters names.
                     */
                    public function getCrystalCallable()
                    {
                        return is_object($this->callback) && method_exists($this->callback, 'getCrystalCallable')
                            ? $this->callback->getCrystalCallable()
                            : $this->callback;
                    }
                };
            }

            /**
             * Middleware allowing only requests with a valid token, the others receive a 403 response.
             *
             * Safe methods (GET, HEAD, OPTIONS) and requests authenticated by a
             * bearer token aren't checked.
             *
             * @return callable
             */
            public function middleware()
            {
                return function ($request, callable $next) {
                    if ($this->skip() || $this->check()) {
                        return $next();
                    }

                    return $this->service('response')->setStatus(403);
                };
            }

            /**
             * Check if the current request doesn't need a token.
             */
            public function skip(): bool
            {
                $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

                if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
                    return true;
                }

                // bearer tokens aren't sent automatically by browsers
                return !empty($this->deps['auth']) && $this->service('auth')->viaToken();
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

        $deps['database'] = new class ($deps) {
            /**
             * Dynamic set of dependencies, used to retrieve the listener service.
             *
             * @var array
             */
            private $deps;

            public function __construct(array &$deps = [])
            {
                $this->deps = &$deps;
            }

            /**
             * Shared PDO instance.
             *
             * @var PDO
             */
            private static $pdo;

            /**
             * Name of the PDO driver, like "mysql" or "sqlite".
             *
             * @var string
             */
            private static $driver;

            /**
             * Whether `select()` accepts only column names, `ORDER BY` terms and numeric limits.
             *
             * @var bool
             */
            private static $strict = false;

            /**
             * Make `select()` refuse the fields, the order and the limit that aren't plain names and numbers,
             * they're SQL otherwise: turn it on when they come from the request.
             *
             * @throws InvalidArgumentException From `select()`, for the values it refuses
             */
            public static function strictSelect(bool $enabled = true)
            {
                static::$strict = $enabled;
            }

            /**
             * Whether the keys of the conditions must be column names.
             *
             * @var bool
             */
            private static $strictWhere = false;

            /**
             * Make the conditions accept only column names as keys: the other keys are SQL, turn it on when the
             * conditions can come from the request (SQL conditions are still available with `table()->whereRaw()`).
             *
             * @throws InvalidArgumentException From the methods receiving conditions, for the keys it refuses
             */
            public static function strictWhere(bool $enabled = true)
            {
                static::$strictWhere = $enabled;
            }

            /**
             * Set a shared PDO connection.
             */
            public static function setPdo(PDO $pdo)
            {
                static::$pdo = $pdo;
                static::$driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
                static::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                static::$pdo->setAttribute(PDO::ATTR_STRINGIFY_FETCHES, true);
            }

            /**
             * Name of the PDO driver of the connection, like "mysql" or "sqlite".
             *
             * @throws LogicException When no connection was set
             */
            public function driver(): string
            {
                static::pdo();

                return (string) static::$driver;
            }

            /**
             * Shared PDO connection, set with `setPdo()`.
             *
             * @throws LogicException When no connection was set
             */
            private static function pdo(): PDO
            {
                if (is_null(static::$pdo)) {
                    throw new LogicException('The database service has no connection, set it with $mf(\'database\')::setPdo(new PDO(...)).');
                }

                return static::$pdo;
            }

            /**
             * Quote a table or column name, using the syntax of the database.
             *
             * Names containing a dot (like `schema.table`) are quoted part by part.
             */
            public function quoteIdentifier(string $name): string
            {
                switch (static::$driver) {
                    case 'mysql':
                        // SQLite reads unknown double quoted identifiers as strings
                    case 'sqlite':
                        $quotes = ['`', '`'];

                        break;

                    case 'sqlsrv':
                    case 'dblib':
                        $quotes = ['[', ']'];

                        break;

                    default:
                        // SQL standard, used by PostgreSQL, Oracle, ...
                        $quotes = ['"', '"'];
                }

                return implode('.', array_map(function ($part) use ($quotes) {
                    return $quotes[0].str_replace($quotes[1], $quotes[1].$quotes[1], $part).$quotes[1];
                }, explode('.', $name)));
            }

            /**
             * Execute a query and parse result rows as array.
             */
            public function query(string $sql, array $params = [])
            {
                $stmt = static::pdo()->prepare($sql);
                $stmt->execute($params);

                return $stmt->fetchAll(PDO::FETCH_ASSOC);
            }

            /**
             * A simple query builder, parsing all the results as array of array.
             *
             * @param array|string              $fields
             * @param array|integer|string|null $where
             * @param string|null               $order
             * @param string|null               $limit
             */
            public function select(string $table, $fields = '*', $where = null, $order = null, $limit = null)
            {
                if (empty($fields)) {
                    $fields = '*';
                }

                if (static::$strict) {
                    $this->checkSelect(is_array($fields) ? implode(', ', $fields) : $fields, $order, $limit);
                }

                if (is_scalar($fields) && preg_match('/[a-zA-Z0-9\_]+/', $fields)) {
                    $fields = [$fields];
                }

                if (is_array($fields)) {
                    $fields = join(', ', array_map(function ($field) {
                        return preg_match('/^[a-zA-Z0-9\_]+$/', $field)
                            ? $this->quoteIdentifier($field)
                            : $field;
                    }, $fields));
                }

                $sql = sprintf('SELECT %s FROM %s', $fields, $this->quoteIdentifier($table));

                $params = [];

                if (!empty($where)) {
                    $where = $this->buildWhereCondition($where);

                    $params += $where['params'];
                    $sql .= sprintf(' WHERE %s', $where['sql']);
                }

                if (!empty($order)) {
                    $sql .= sprintf(' ORDER BY %s', $order);
                }

                if (!empty($limit)) {
                    $sql .= sprintf(' LIMIT %s', $limit);
                }

                return $this->query($sql, $params);
            }

            /**
             * Refuse what isn't a plain list of columns, `ORDER BY` terms or a numeric limit (see `strictSelect()`).
             *
             * @throws InvalidArgumentException
             */
            private function checkSelect($fields, $order, $limit)
            {
                $name = '[a-zA-Z0-9_]+(?:\.[a-zA-Z0-9_]+)?';

                if (!preg_match('/^\s*(?:\*|'.$name.')(?:\s*,\s*(?:\*|'.$name.'))*\s*$/D', (string) $fields)) {
                    throw new InvalidArgumentException('The fields of select() must be column names.');
                }

                if (!empty($order) && !preg_match('/^\s*'.$name.'(?:\s+(?:ASC|DESC))?(?:\s*,\s*'.$name.'(?:\s+(?:ASC|DESC))?)*\s*$/Di', (string) $order)) {
                    throw new InvalidArgumentException('The order of select() must be column names with ASC or DESC.');
                }

                if (!empty($limit) && !preg_match('/^\s*[0-9]+(?:\s*(?:,|OFFSET)\s*[0-9]+)?\s*$/Di', (string) $limit)) {
                    throw new InvalidArgumentException('The limit of select() must be a number.');
                }
            }

            /**
             * Given an array of columns and values, creates a row in the table.
             *
             * @return integer|string
             */
            public function create(string $table, array $values)
            {
                if (empty($values)) {
                    throw new InvalidArgumentException('No values to create the row with.');
                }

                // positional placeholders: the column names (that can come from a request) are only quoted
                $params = array_values($values);
                $sql = sprintf(
                    'INSERT INTO %s (%s) VALUES (%s)',
                    $this->quoteIdentifier($table),
                    implode(', ', array_map([$this, 'quoteIdentifier'], array_keys($values))),
                    implode(', ', array_fill(0, count($params), '?'))
                );

                if ('pgsql' === static::$driver) {
                    // lastInsertId() fails without a sequence, aborting the current transaction
                    $rows = $this->query($sql.' RETURNING *', $params);
                    $lastInsertId = $rows[0]['id'] ?? false;
                } else {
                    $this->query($sql, $params);
                    $lastInsertId = static::pdo()->lastInsertId();
                }

                // without auto increment (MySQL returns "0") the inserted id is used
                if (empty($lastInsertId) && isset($values['id'])) {
                    $lastInsertId = $values['id'];
                }

                $id = is_numeric($lastInsertId)
                    ? (int) $lastInsertId
                    : $lastInsertId;

                $this->emit('database:created', ['table' => $table, 'values' => $values, 'id' => $id]);

                return $id;
            }

            /**
             * Create a row, or update the existing one with the same values in the `$uniqueBy` columns (they need
             * a unique index): `upsert('counters', ['name' => 'visits', 'total' => 1], ['name'], ['total'])`.
             *
             * @param string[]      $uniqueBy Columns of the unique index
             * @param string[]|null $update   Columns changed when the row exists, all but the unique ones when null,
             *                                none when empty (the existing row is left as it is)
             *
             * @throws LogicException For databases other than MySQL, MariaDB, PostgreSQL and SQLite
             */
            public function upsert(string $table, array $values, array $uniqueBy, $update = null)
            {
                if (empty($values) || empty($uniqueBy)) {
                    throw new InvalidArgumentException('Values and unique columns are required.');
                }

                $update = is_null($update) ? array_values(array_diff(array_keys($values), $uniqueBy)) : $update;
                $quote = [$this, 'quoteIdentifier'];
                $sql = sprintf(
                    'INSERT INTO %s (%s) VALUES (%s)',
                    $this->quoteIdentifier($table),
                    implode(', ', array_map($quote, array_keys($values))),
                    implode(', ', array_fill(0, count($values), '?'))
                );

                switch ($this->driver()) {
                    case 'mysql':
                        // without columns to change the first unique one is set to itself: nothing changes
                        $set = $update
                            ? array_map(function ($column) {
                                return $this->quoteIdentifier($column).' = VALUES('.$this->quoteIdentifier($column).')';
                            }, $update)
                            : [$this->quoteIdentifier($uniqueBy[0]).' = '.$this->quoteIdentifier($uniqueBy[0])];
                        $sql .= ' ON DUPLICATE KEY UPDATE '.implode(', ', $set);

                        break;

                    case 'sqlite':
                    case 'pgsql':
                        $sql .= ' ON CONFLICT ('.implode(', ', array_map($quote, $uniqueBy)).') ';
                        $sql .= $update
                            ? 'DO UPDATE SET '.implode(', ', array_map(function ($column) {
                                return $this->quoteIdentifier($column).' = excluded.'.$this->quoteIdentifier($column);
                            }, $update))
                            : 'DO NOTHING';

                        break;

                    default:
                        throw new LogicException('upsert() supports MySQL, MariaDB, PostgreSQL and SQLite.');
                }

                $this->query($sql, array_values($values));
            }

            /**
             * Retrieve a single record.
             */
            public function read(string $table, $where, $key = 'id')
            {
                $where = $this->where($where, $key);
                $stmt = static::pdo()->prepare(sprintf(
                    'SELECT * FROM %s WHERE %s LIMIT 1',
                    $this->quoteIdentifier($table),
                    $where['sql']
                ));
                $stmt->execute($where['params']);

                return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
            }

            /**
             * Update one or more records based on the shared conditions system.
             */
            public function update(string $table, array $values, $where, $key = 'id')
            {
                if (empty($values)) {
                    throw new InvalidArgumentException('No values to update the rows with.');
                }

                $where = $this->where($where, $key);
                // placeholders can't be mixed: positional for conditions with "?", named and numbered
                // otherwise (column names are never used as placeholders), so they don't collide with the ones of the conditions
                $positional = !empty($where['params']) && array_is_list($where['params']);
                $set = [];
                $params = [];

                $index = 0;

                foreach ($values as $column => $value) {
                    $placeholder = $positional ? '?' : ':crystal_set_'.$index++;
                    $set[] = sprintf('%s = %s', $this->quoteIdentifier($column), $placeholder);

                    if ($positional) {
                        $params[] = $value;
                    } else {
                        $params[$placeholder] = $value;
                    }
                }

                $stmt = static::pdo()->prepare(sprintf(
                    'UPDATE %s SET %s WHERE %s',
                    $this->quoteIdentifier($table),
                    implode(', ', $set),
                    $where['sql']
                ));

                $done = $stmt->execute($positional ? array_merge($params, $where['params']) : $params + $where['params']);

                $this->emit('database:updated', ['table' => $table, 'values' => $values, 'where' => $where['sql'], 'params' => $where['params']]);

                return $done;
            }

            /**
             * Delete one or more records based on the shared conditions system.
             */
            public function delete(string $table, $where, $key = 'id')
            {
                $where = $this->where($where, $key);
                $stmt = static::pdo()->prepare(sprintf(
                    'DELETE FROM %s WHERE %s',
                    $this->quoteIdentifier($table),
                    $where['sql']
                ));

                $done = $stmt->execute($where['params']);

                $this->emit('database:deleted', ['table' => $table, 'where' => $where['sql'], 'params' => $where['params']]);

                return $done;
            }

            /**
             * Query builder of a table, the methods can be chained:
             *
             *     $database->table('users')->where('active', 1)->where('age', '>=', 18)->orderBy('name')->limit(10)->get();
             *
             * Values are always query parameters, table and column names are quoted and
             * must be plain names (letters, numbers, underscores and dots), so they can't
             * contain SQL.
             *
             * - `where($column, $value)`, `where($column, $operator, $value)`: conditions joined by AND.
             *   Operators are `=`, `!=`, `<>`, `<`, `<=`, `>`, `>=`, `LIKE` and `NOT LIKE`; an array
             *   is `IN` (`NOT IN` with `!=`), `null` is `IS NULL` (`IS NOT NULL` with `!=`)
             * - `whereRaw($sql, $params)`: an SQL condition with `?` placeholders
             * - `select($columns)`, `orderBy($column, $direction)`, `limit($limit)`, `offset($offset)` (needs a limit)
             * - `get()` (rows), `first()` (a row or null), `value($column)`, `pluck($column)`, `count()`, `exists()`
             * - `update($values)` and `delete()` return the number of rows, they need a condition
             * - `join($table, $first, $operator, $second)`, `leftJoin(...)`: join another table, name the columns
             *   with the table (`posts.user_id`) and select them, `select(['users.name', 'posts.title'])`;
             *   updating and deleting with a join isn't supported
             * - `groupBy($columns)`, `having($column, $operator, $value)`, `havingRaw($sql, $params)`
             * - `sum($column)`, `avg($column)`, `min($column)`, `max($column)`: a number, null when there are no rows
             * - `chunk($size, $callback)`: the rows in groups, the callback can return false to stop
             * - `softDeletes($column)`: `delete()` sets the column to the current time instead of deleting the rows
             *   and the trashed rows are left out, see `withTrashed()`, `onlyTrashed()`, `restore()` and `forceDelete()`
             * - `hasMany($name, $table, $foreignKey)`, `hasOne(...)`, `belongsTo(...)`: load the related rows of `get()` and
             *   `first()` with a single query for all of them, instead of one for each row
             *
             * @return object
             */
            public function table(string $table)
            {
                $run = function (string $sql, array $params, bool $fetch) {
                    $stmt = static::pdo()->prepare($sql);
                    $stmt->execute($params);

                    return $fetch ? $stmt->fetchAll(PDO::FETCH_ASSOC) : $stmt->rowCount();
                };

                return new class ($this, $table, $run) {
                    private $database;
                    private $table;
                    private $run;
                    private $columns = ['*'];
                    private $conditions = [];
                    private $params = [];
                    private $orders = [];
                    private $joins = [];
                    private $groups = [];
                    private $having = [];
                    private $havingParams = [];
                    private $relations = [];
                    private $softDeletes;
                    private $softDeletesColumn;
                    private $trashed = 'without';
                    private $limit;
                    private $offset;

                    private static $operators = ['=', '!=', '<>', '<', '<=', '>', '>=', 'LIKE', 'NOT LIKE'];

                    public function __construct($database, string $table, callable $run)
                    {
                        $this->database = $database;
                        $this->table = $table;
                        $this->quote($table);
                        $this->run = $run;
                    }

                    public function select($columns = ['*'])
                    {
                        $this->columns = array_map(function ($column) {
                            return '*' === $column ? '*' : $this->quote($column);
                        }, (array) $columns);

                        return $this;
                    }

                    /**
                     * @param mixed $operator Operator, or the value when there are two arguments
                     * @param mixed $value
                     */
                    public function where(string $column, $operator = null, $value = null)
                    {
                        if (2 === func_num_args()) {
                            $value = $operator;
                            $operator = '=';
                        }

                        $operator = strtoupper(trim((string) $operator));
                        $quoted = $this->quote($column);

                        if (is_null($value) && in_array($operator, ['=', '!=', '<>'], true)) {
                            $this->conditions[] = $quoted.('=' === $operator ? ' IS NULL' : ' IS NOT NULL');

                            return $this;
                        }

                        if (is_array($value)) {
                            if (!in_array($operator, ['=', '!=', '<>'], true)) {
                                throw new InvalidArgumentException('Only the = and != operators can be used with arrays.');
                            }

                            // an empty list matches nothing (or everything for NOT IN)
                            $this->conditions[] = empty($value)
                                ? ('=' === $operator ? '1 = 0' : '1 = 1')
                                : $quoted.('=' === $operator ? ' IN ' : ' NOT IN ').'('.implode(', ', array_fill(0, count($value), '?')).')';
                            $this->params = array_merge($this->params, array_values($value));

                            return $this;
                        }

                        if (!in_array($operator, self::$operators, true) || !is_scalar($value)) {
                            throw new InvalidArgumentException('Invalid operator or value for the "'.$column.'" condition.');
                        }

                        $this->conditions[] = $quoted.' '.$operator.' ?';
                        $this->params[] = $value;

                        return $this;
                    }

                    /**
                     * @param array $params Values of the `?` placeholders
                     */
                    public function whereRaw(string $sql, array $params = [])
                    {
                        $this->conditions[] = '('.$sql.')';
                        $this->params = array_merge($this->params, array_values($params));

                        return $this;
                    }

                    /**
                     * Join another table: `join('posts', 'users.id', '=', 'posts.user_id')`.
                     */
                    public function join(string $table, string $first, string $operator, string $second)
                    {
                        return $this->addJoin('INNER', $table, $first, $operator, $second);
                    }

                    public function leftJoin(string $table, string $first, string $operator, string $second)
                    {
                        return $this->addJoin('LEFT', $table, $first, $operator, $second);
                    }

                    /**
                     * @param string|string[] $columns
                     */
                    public function groupBy($columns)
                    {
                        foreach ((array) $columns as $column) {
                            $this->groups[] = $this->quote($column);
                        }

                        return $this;
                    }

                    /**
                     * A condition on a column or an aggregate (`COUNT(*)` isn't a name: use `havingRaw()`).
                     *
                     * @param mixed $operator Operator, or the value when there are two arguments
                     * @param mixed $value
                     */
                    public function having(string $column, $operator = null, $value = null)
                    {
                        if (2 === func_num_args()) {
                            $value = $operator;
                            $operator = '=';
                        }

                        $operator = strtoupper(trim((string) $operator));

                        if (!in_array($operator, self::$operators, true) || !is_scalar($value)) {
                            throw new InvalidArgumentException('Invalid operator or value for the "'.$column.'" condition.');
                        }

                        $this->having[] = $this->quote($column).' '.$operator.' ?';
                        $this->havingParams[] = $value;

                        return $this;
                    }

                    /**
                     * @param array $params Values of the `?` placeholders
                     */
                    public function havingRaw(string $sql, array $params = [])
                    {
                        $this->having[] = '('.$sql.')';
                        $this->havingParams = array_merge($this->havingParams, array_values($params));

                        return $this;
                    }

                    public function orderBy(string $column, string $direction = 'asc')
                    {
                        $direction = strtoupper($direction);

                        if (!in_array($direction, ['ASC', 'DESC'], true)) {
                            throw new InvalidArgumentException('The direction must be asc or desc.');
                        }

                        $this->orders[] = $this->quote($column).' '.$direction;

                        return $this;
                    }

                    public function limit(int $limit)
                    {
                        $this->limit = max(0, $limit);

                        return $this;
                    }

                    public function offset(int $offset)
                    {
                        $this->offset = max(0, $offset);

                        return $this;
                    }

                    /**
                     * Rows, each one an array.
                     */
                    public function get(): array
                    {
                        return $this->load($this->rows());
                    }

                    /**
                     * The first row, null when there are none.
                     *
                     * @return array|null
                     */
                    public function first()
                    {
                        $rows = $this->load($this->firstRows());

                        return $rows[0] ?? null;
                    }

                    /**
                     * Value of a column of the first row, null when there are none.
                     *
                     * @return mixed
                     */
                    public function value(string $column)
                    {
                        $rows = (clone $this)->select($column)->firstRows();

                        return empty($rows) ? null : array_first($rows[0]);
                    }

                    /**
                     * Values of a column.
                     */
                    public function pluck(string $column): array
                    {
                        // the rows are named after the column, without the table
                        return array_column((clone $this)->select($column)->rows(), substr(strrchr('.'.$column, '.'), 1));
                    }

                    public function count(): int
                    {
                        if (!$this->groups && !$this->having) {
                            return (int) $this->aggregate('COUNT(*)');
                        }

                        // the groups are counted, not the rows of the first one
                        $rows = call_user_func(
                            $this->run,
                            'SELECT COUNT(*) AS aggregate FROM ('.$this->sql('COUNT(*) AS size', false).') AS crystal_groups',
                            array_merge($this->params, $this->havingParams),
                            true
                        );

                        return (int) $rows[0]['aggregate'];
                    }

                    /**
                     * @return int|float|null
                     */
                    public function sum(string $column)
                    {
                        return $this->aggregate('SUM('.$this->quote($column).')');
                    }

                    /**
                     * @return int|float|null
                     */
                    public function avg(string $column)
                    {
                        return $this->aggregate('AVG('.$this->quote($column).')');
                    }

                    /**
                     * @return int|float|string|null
                     */
                    public function min(string $column)
                    {
                        return $this->aggregate('MIN('.$this->quote($column).')');
                    }

                    /**
                     * @return int|float|string|null
                     */
                    public function max(string $column)
                    {
                        return $this->aggregate('MAX('.$this->quote($column).')');
                    }

                    /**
                     * Process the rows in groups of `$size`, ordered like the query (add an `orderBy()` on a
                     * unique column to get a stable order). The callback receives the rows and the number of the group,
                     * returning false it stops. Changing the rows that the conditions select may skip some of them.
                     *
                     * @return bool False when the callback stopped it
                     */
                    public function chunk(int $size, callable $callback): bool
                    {
                        if ($size < 1) {
                            throw new InvalidArgumentException('The size of the groups must be at least 1.');
                        }

                        for ($page = 1; ; ++$page) {
                            $copy = clone $this;
                            $copy->limit = $size;
                            $copy->offset = ($page - 1) * $size;
                            $rows = $copy->get();

                            if (empty($rows)) {
                                return true;
                            }

                            if (false === call_user_func($callback, $rows, $page)) {
                                return false;
                            }

                            if (count($rows) < $size) {
                                return true;
                            }
                        }
                    }

                    /**
                     * Make `delete()` mark the rows with the time of the deletion instead of removing them: the
                     * marked rows are left out of the queries, `restore()` brings them back and `forceDelete()` removes them.
                     *
                     * @param string $column Column with the time of the deletion, null when not deleted
                     */
                    public function softDeletes(string $column = 'deleted_at')
                    {
                        $this->softDeletes = $this->quote($column);
                        // qualified with the table: joined tables can have the same column
                        $this->softDeletesColumn = $this->quote(false === strpos($column, '.') ? $this->table.'.'.$column : $column);
                        $this->trashed = 'without';

                        return $this;
                    }

                    public function withTrashed()
                    {
                        $this->trashed = 'with';

                        return $this;
                    }

                    public function onlyTrashed()
                    {
                        $this->trashed = 'only';

                        return $this;
                    }

                    /**
                     * Delete the rows for good, trashed or not.
                     */
                    public function forceDelete(): int
                    {
                        $this->requireConditions();
                        $this->noJoins();

                        $copy = clone $this;
                        $copy->trashed = 'with';

                        return call_user_func(
                            $this->run,
                            'DELETE FROM '.$this->quote($this->table).$copy->clause(),
                            $this->params,
                            false
                        );
                    }

                    /**
                     * Bring the trashed rows back.
                     */
                    public function restore(): int
                    {
                        $this->requireSoftDeletes();
                        $this->requireConditions();
                        $this->noJoins();

                        $copy = clone $this;
                        $copy->trashed = 'only';

                        return call_user_func(
                            $this->run,
                            'UPDATE '.$this->quote($this->table).' SET '.$this->softDeletes.' = NULL'.$copy->clause(),
                            $this->params,
                            false
                        );
                    }

                    /**
                     * Load the rows of another table with the ones of `get()` and `first()`, in the field `$name`:
                     * a list for `hasMany()` (rows of `$table` with the `$foreignKey` equal to the `$localKey` of the row),
                     * a row or null for `hasOne()` and for `belongsTo()` (the row of `$table` with the key `$ownerKey`
                     * equal to the `$foreignKey` of the row).
                     *
                     * The callback receives the query of the related rows, to filter or sort them or to load
                     * their relations: it must keep the key column in the selected ones.
                     *
                     * @param callable|null $callback
                     */
                    public function hasMany(string $name, string $table, string $foreignKey, string $localKey = 'id', $callback = null)
                    {
                        return $this->relation($name, 'many', $table, $foreignKey, $localKey, $callback);
                    }

                    /**
                     * @param callable|null $callback
                     */
                    public function hasOne(string $name, string $table, string $foreignKey, string $localKey = 'id', $callback = null)
                    {
                        return $this->relation($name, 'one', $table, $foreignKey, $localKey, $callback);
                    }

                    /**
                     * @param callable|null $callback
                     */
                    public function belongsTo(string $name, string $table, string $foreignKey, string $ownerKey = 'id', $callback = null)
                    {
                        return $this->relation($name, 'owner', $table, $ownerKey, $foreignKey, $callback);
                    }

                    public function exists(): bool
                    {
                        return $this->count() > 0;
                    }

                    /**
                     * Update the rows, returning how many.
                     *
                     * @throws LogicException Without conditions: it would change every row
                     */
                    public function update(array $values): int
                    {
                        if (empty($values)) {
                            throw new InvalidArgumentException('No values to update the rows with.');
                        }

                        $this->requireConditions();
                        $this->noJoins();

                        $set = implode(', ', array_map(function ($column) {
                            return $this->quote($column).' = ?';
                        }, array_keys($values)));

                        return call_user_func(
                            $this->run,
                            'UPDATE '.$this->quote($this->table).' SET '.$set.$this->clause(),
                            array_merge(array_values($values), $this->params),
                            false
                        );
                    }

                    /**
                     * Delete the rows, returning how many.
                     *
                     * @throws LogicException Without conditions: it would delete every row
                     */
                    public function delete(): int
                    {
                        $this->requireConditions();
                        $this->noJoins();

                        if (!is_null($this->softDeletes)) {
                            return call_user_func(
                                $this->run,
                                'UPDATE '.$this->quote($this->table).' SET '.$this->softDeletes.' = ?'.$this->clause(),
                                array_merge([date('Y-m-d H:i:s')], $this->params),
                                false
                            );
                        }

                        return call_user_func(
                            $this->run,
                            'DELETE FROM '.$this->quote($this->table).$this->clause(),
                            $this->params,
                            false
                        );
                    }

                    private function rows(): array
                    {
                        return $this->fetch(implode(', ', $this->columns));
                    }

                    /**
                     * The first row, in a list, without loading the relations.
                     */
                    private function firstRows(): array
                    {
                        $limit = $this->limit;
                        $rows = $this->limit(1)->rows();
                        $this->limit = $limit;

                        return $rows;
                    }

                    private function aggregate(string $expression)
                    {
                        $rows = $this->fetch($expression.' AS aggregate', false);

                        if (empty($rows) || is_null($rows[0]['aggregate'])) {
                            return 'COUNT(*)' === $expression ? 0 : null;
                        }

                        $value = $rows[0]['aggregate'];

                        return is_numeric($value) ? $value + 0 : $value;
                    }

                    private function fetch(string $columns, bool $ordered = true): array
                    {
                        return call_user_func($this->run, $this->sql($columns, $ordered), array_merge($this->params, $this->havingParams), true);
                    }

                    private function sql(string $columns, bool $ordered): string
                    {
                        if (!is_null($this->offset) && is_null($this->limit)) {
                            throw new LogicException('An offset needs a limit.');
                        }

                        $sql = 'SELECT '.$columns.' FROM '.$this->quote($this->table).implode('', $this->joins).$this->clause();

                        if ($this->groups) {
                            $sql .= ' GROUP BY '.implode(', ', $this->groups);
                        }

                        if ($this->having) {
                            $sql .= ' HAVING '.implode(' AND ', $this->having);
                        }

                        if ($ordered && $this->orders) {
                            $sql .= ' ORDER BY '.implode(', ', $this->orders);
                        }

                        if ($ordered && !is_null($this->limit)) {
                            $sql .= ' LIMIT '.$this->limit.(is_null($this->offset) ? '' : ' OFFSET '.$this->offset);
                        }

                        return $sql;
                    }

                    private function addJoin(string $type, string $table, string $first, string $operator, string $second)
                    {
                        if (!in_array($operator, ['=', '!=', '<>', '<', '<=', '>', '>='], true)) {
                            throw new InvalidArgumentException('Invalid operator for the join: '.$operator);
                        }

                        $this->joins[] = ' '.$type.' JOIN '.$this->quote($table).' ON '.$this->quote($first).' '.$operator.' '.$this->quote($second);

                        return $this;
                    }

                    private function relation(string $name, string $type, string $table, string $relatedKey, string $localKey, $callback)
                    {
                        $this->quote($table);
                        $this->quote($relatedKey);
                        $this->quote($localKey);

                        if (!is_null($callback) && !is_callable($callback)) {
                            throw new InvalidArgumentException('The callback of the "'.$name.'" relation isn\'t callable.');
                        }

                        $this->relations[$name] = [$type, $table, $relatedKey, $localKey, $callback];

                        return $this;
                    }

                    /**
                     * Add the relations to the rows: a query for each relation, whatever the number of rows.
                     */
                    private function load(array $rows): array
                    {
                        foreach ($this->relations as $name => $relation) {
                            list($type, $table, $relatedKey, $localKey, $callback) = $relation;
                            $local = substr(strrchr('.'.$localKey, '.'), 1);
                            $related = substr(strrchr('.'.$relatedKey, '.'), 1);
                            $values = [];

                            foreach ($rows as $row) {
                                if (isset($row[$local])) {
                                    $values[$row[$local]] = $row[$local];
                                }
                            }

                            $found = [];

                            if ($values) {
                                $query = $this->database->table($table)->where($relatedKey, array_values($values));

                                if ($callback) {
                                    call_user_func($callback, $query);
                                }

                                foreach ($query->get() as $item) {
                                    $found[$item[$related] ?? null][] = $item;
                                }
                            }

                            foreach ($rows as $index => $row) {
                                $items = isset($row[$local]) ? ($found[$row[$local]] ?? []) : [];
                                $rows[$index][$name] = 'many' === $type ? $items : ($items[0] ?? null);
                            }
                        }

                        return $rows;
                    }

                    private function clause(): string
                    {
                        $conditions = $this->conditions;

                        if (!is_null($this->softDeletes) && 'with' !== $this->trashed) {
                            $column = $this->softDeletesColumn;
                            array_unshift($conditions, $column.('only' === $this->trashed ? ' IS NOT NULL' : ' IS NULL'));
                        }

                        return $conditions ? ' WHERE '.implode(' AND ', $conditions) : '';
                    }

                    private function requireSoftDeletes()
                    {
                        if (is_null($this->softDeletes)) {
                            throw new LogicException('Enable the soft deletes with softDeletes() first.');
                        }
                    }

                    private function noJoins()
                    {
                        if ($this->joins) {
                            throw new LogicException('Updating or deleting rows of a query with joins isn\'t supported.');
                        }
                    }

                    private function requireConditions()
                    {
                        if (empty($this->conditions)) {
                            throw new LogicException('Updating or deleting without conditions would change every row.');
                        }
                    }

                    /**
                     * A table or column name, quoted: it can't contain SQL.
                     */
                    private function quote(string $name): string
                    {
                        if (!preg_match('/^[a-zA-Z0-9_]+(\\.[a-zA-Z0-9_]+)*$/', $name)) {
                            throw new InvalidArgumentException('Invalid name: '.$name);
                        }

                        return $this->database->quoteIdentifier($name);
                    }
                };
            }

            // === TRANSACTIONS ===
            /**
             * @link https://www.php.net/manual/en/pdo.begintransaction.php
             */
            public function beginTransaction()
            {
                return static::pdo()->beginTransaction();
            }

            /**
             * @link https://www.php.net/manual/en/pdo.commit.php
             */
            public function commit()
            {
                return static::pdo()->commit();
            }

            /**
             * @link https://www.php.net/manual/en/pdo.rollback.php
             */
            public function rollBack()
            {
                return static::pdo()->rollBack();
            }

            /**
             * @link https://www.php.net/manual/en/pdo.intransaction.php
             */
            public function inTransaction()
            {
                return static::pdo()->inTransaction();
            }

            /**
             * Grouping of database operations, this allows their executions
             * without making changes if one of them fails.
             *
             * @return mixed The output of the callback.
             */
            public function transactional(callable $callback)
            {
                // inside a transaction the callback is part of it: the outer one commits or rolls back
                if ($this->inTransaction()) {
                    return $callback();
                }

                $this->beginTransaction();

                try {
                    $output = $callback();

                    $this->commit();

                    return $output;
                } catch (Throwable $exception) {
                    // the transaction may be already closed (like by the implicit commit of a DDL statement in MySQL)
                    if ($this->inTransaction()) {
                        $this->rollBack();
                    }

                    throw $exception;
                }
            }

            /**
             * Conditions of read, update and delete: associative arrays are
             * conditions like the ones of select, other values are matched by the key.
             */
            private function where($where, $key): array
            {
                return is_array($where) && !empty($where) && !array_is_list($where)
                    ? $this->buildWhereCondition($where)
                    : $this->buildWhereCondition($where, $key);
            }

            private function buildWhereCondition(): array
            {
                $value = func_get_arg(0);

                if (1 === func_num_args()) {
                    if (empty($value)) {
                        return [
                            'params' => [],
                            'sql' => ''
                        ];
                    }

                    // 1 => `id` = 1
                    // 'foo' => `id` = "foo"
                    // [1, 'foo'] => `id` IN (1, "foo")
                    if (is_scalar($value) || array_is_list($value)) {
                        return $this->buildWhereCondition($value, 'id');
                    }

                    if (is_array($value)) {
                        // ['field1 >= ? AND field1 <= ?' => [42, 100], 'field2 LIKE ?' => '%test%'] => (field1 >= ? AND field1 <= ?) AND field2 LIKE ?
                        // ['bar' => 'foo', 'lorem' => 'ipsum'] => `bar` = "foo" AND `lorem` = "ipsum"
                        $sql = '';
                        $params = [];
                        $positional = false;
                        $named = false;

                        // PDO can't combine named and positional placeholders (SQLite binds the
                        // positional values to the named placeholders), so the conditions on the
                        // columns use the placeholders of the SQL conditions
                        foreach ($value as $k => $v) {
                            if (!preg_match('/^[a-zA-Z0-9\_]+$/', $k)) {
                                if (static::$strictWhere) {
                                    throw new InvalidArgumentException('The keys of the conditions must be column names.');
                                }

                                $positional = $positional || is_scalar($v) || (is_array($v) && !empty($v) && array_is_list($v));
                                $named = $named || (is_array($v) && !array_is_list($v));
                            }
                        }

                        if ($positional && $named) {
                            throw new InvalidArgumentException('Named and positional placeholders can\'t be combined in the same conditions.');
                        }

                        foreach ($value as $k => $v) {
                            if (preg_match('/^[a-zA-Z0-9\_]+$/', $k)) {
                                $column = $k;
                                $k = sprintf('%s = %s', $this->quoteIdentifier($column), $positional ? '?' : ':'.$column);
                                $v = $positional ? [$v] : [$column => $v];
                            }

                            if (!empty($sql)) {
                                $sql .= ' AND ';
                            }

                            $sql .= sprintf('(%s)', $k);

                            if (is_scalar($v)) {
                                $v = [$v];
                            }

                            if (array_is_list($v)) {
                                array_push($params, ...$v);

                                continue;
                            }

                            $params += $v;
                        }

                        return [
                            'params' => $params,
                            'sql' => $sql,
                        ];
                    }
                }

                if (2 === func_num_args()) {
                    $key = func_get_arg(1);
                    $prefixed = ':'.$key;

                    if (is_array($value) && array_is_list($value)) {
                        // [], 'bar' => no rows, instead of an invalid `bar` IN ()
                        if (empty($value)) {
                            return [
                                'params' => [],
                                'sql' => '1 = 0',
                            ];
                        }

                        // [1, 2], 'bar' => `bar` IN (1, 2), a placeholder for each value
                        $params = [];

                        foreach (array_values($value) as $index => $item) {
                            $params[$prefixed.'_'.$index] = $item;
                        }

                        return [
                            'params' => $params,
                            'sql' => sprintf('%s IN (%s)', $this->quoteIdentifier($key), implode(', ', array_keys($params))),
                        ];
                    }

                    // 'foo', 'bar' => `bar` = "foo"
                    return [
                        'params' => [
                            $prefixed => $value
                        ],
                        'sql' => sprintf('%s = %s', $this->quoteIdentifier($key), $prefixed),
                    ];
                }

                // not reachable: other types are refused by array_is_list() above
                throw new InvalidArgumentException(sprintf('Conditions of type "%s" are not supported.', gettype($value)));
            }

            /**
             * Dispatch an event of the service, when the listener service can do it.
             */
            private function emit(string $name, array $data = [])
            {
                $listener = $this->deps['listener'] ?? null;

                if (is_object($listener) && method_exists($listener, 'emit')) {
                    $listener->emit($name, $data);
                }
            }
        };

        /**
         * Error handling, enabled by `enable()`.
         *
         * When enabled:
         * - exceptions are reported (5xx only) and rendered as error responses,
         *   with details in debug mode
         * - PHP warnings and notices are converted to ErrorException
         * - requests not matching any route receive a 404 (or 405) response
         *
         * Exceptions with a `getStatusCode()` method (like the ones thrown by
         * `abort()`) set the status code, `getHeaders()` the headers.
         */
        $deps['errors'] = new class ($deps) {
            /**
             * Dynamic set of dependencies, used to retrieve the request, response, router and logger services.
             *
             * @var array
             */
            private $deps;

            /**
             * @var bool
             */
            private $enabled = false;

            /**
             * @var bool
             */
            private $debug = false;

            /**
             * Whether an error response has been sent.
             *
             * @var bool
             */
            private $sent = false;

            /**
             * Options, see `enable()`.
             *
             * @var array
             */
            private $options = [
                'json' => null,
                'problem' => false,
            ];

            /**
             * Custom renderer, receives status, exception (or null) and request, returns a response.
             *
             * @var callable|null
             */
            private $renderer;

            /**
             * Custom reporter, receives the exception.
             *
             * @var callable|null
             */
            private $reporter;

            /**
             * Reason phrases of the most common status codes.
             *
             * @var string[]
             */
            private $phrases = [
                400 => 'Bad Request',
                401 => 'Unauthorized',
                403 => 'Forbidden',
                404 => 'Not Found',
                405 => 'Method Not Allowed',
                409 => 'Conflict',
                410 => 'Gone',
                413 => 'Payload Too Large',
                415 => 'Unsupported Media Type',
                422 => 'Unprocessable Content',
                429 => 'Too Many Requests',
                500 => 'Internal Server Error',
                501 => 'Not Implemented',
                502 => 'Bad Gateway',
                503 => 'Service Unavailable',
                504 => 'Gateway Timeout',
            ];

            /**
             * @param array $deps Dynamic set of dependencies.
             */
            public function __construct(array &$deps = [])
            {
                $this->deps = &$deps;
            }

            /**
             * Enable the error handling.
             *
             * Options:
             * - json: regular expression of the paths always answered in JSON (like `/api/.*`),
             *   relative to the base path like the routes, the other ones are JSON when requested
             * - problem: JSON responses are Problem Details (RFC 9457), with the
             *   `application/problem+json` content type
             *
             * @param bool  $debug   Show the exceptions details, never enable it in production
             * @param array $options Options
             *
             * @link https://www.rfc-editor.org/rfc/rfc9457
             *
             * @throws InvalidArgumentException For unknown options
             */
            public function enable(bool $debug = false, array $options = [])
            {
                $unknown = array_diff_key($options, $this->options);

                if (!empty($unknown)) {
                    throw new InvalidArgumentException(sprintf('Unknown errors options: %s.', implode(', ', array_keys($unknown))));
                }

                $this->debug = $debug;
                $this->options = $options + $this->options;

                if ($this->enabled) {
                    return;
                }

                $this->enabled = true;

                set_error_handler(function ($severity, $message, $file, $line) {
                    // errors silenced with @ or excluded by error_reporting, and deprecations
                    if (!(error_reporting() & $severity) || in_array($severity, [E_DEPRECATED, E_USER_DEPRECATED], true)) {
                        return false;
                    }

                    throw new ErrorException($message, 0, $severity, $file, $line);
                });

                // exceptions thrown outside the route callbacks
                if (!empty($_SERVER['REQUEST_URI'])) {
                    set_exception_handler(function ($exception) {
                        $this->send($this->handle($exception));
                    });
                }
            }

            public function isEnabled(): bool
            {
                return $this->enabled;
            }

            public function isDebug(): bool
            {
                return $this->debug;
            }

            /**
             * Whether an error response has been sent, the route callbacks aren't invoked after it.
             */
            public function hasSent(): bool
            {
                return $this->sent;
            }

            /**
             * Set a custom renderer, it receives status, exception (or null) and request,
             * it returns a response or null to use the default one.
             */
            public function setRenderer(callable $renderer)
            {
                $this->renderer = $renderer;
            }

            /**
             * Set a custom reporter, it receives the exceptions with a 5xx status code.
             * By default they're logged with the logger service.
             */
            public function setReporter(callable $reporter)
            {
                $this->reporter = $reporter;
            }

            /**
             * Stop the request with an error response.
             *
             * @throws RuntimeException Always, with the `getStatusCode` and `getHeaders` methods
             */
            public function abort(int $status, string $message = '', array $headers = [])
            {
                throw new class ($status, $message, $headers) extends RuntimeException {
                    private $status;
                    private $headers;

                    public function __construct(int $status, string $message, array $headers)
                    {
                        parent::__construct($message);
                        $this->status = $status;
                        $this->headers = $headers;
                    }

                    public function getStatusCode(): int
                    {
                        return $this->status;
                    }

                    public function getHeaders(): array
                    {
                        return $this->headers;
                    }
                };
            }

            /**
             * Report an exception and render its response.
             *
             * @param Throwable $exception
             *
             * @return object
             */
            public function handle($exception)
            {
                $status = method_exists($exception, 'getStatusCode') ? (int) $exception->getStatusCode() : 500;
                $headers = method_exists($exception, 'getHeaders') ? (array) $exception->getHeaders() : [];

                if ($status >= 500) {
                    $this->report($exception);
                }

                $response = $this->response($status, $exception);

                foreach ($headers as $name => $value) {
                    $response->setHeader($name, (string) $value);
                }

                return $response;
            }

            /**
             * Response of a request not matching any route.
             *
             * @param string[] $methods Methods (regular expressions) of the routes matching the path
             *
             * @return object
             */
            public function notFound(array $methods = [])
            {
                if (empty($methods)) {
                    return $this->response(404);
                }

                $router = $this->deps['router'] ?? null;

                if (is_object($router) && method_exists($router, 'allowedMethods')) {
                    $allowed = $router->allowedMethods($methods);
                } else {
                    // the router has been replaced
                    $allowed = [];

                    foreach ($methods as $method) {
                        if (preg_match('#^[A-Za-z]+(\|[A-Za-z]+)*$#', $method)) {
                            $allowed = array_merge($allowed, explode('|', strtoupper($method)));
                        }
                    }

                    $allowed = array_unique($allowed);
                }

                $response = $this->response(405);

                if (!empty($allowed)) {
                    $response->setHeader('Allow', implode(', ', $allowed));
                }

                return $response;
            }

            /**
             * Render an error response, JSON when requested by the client
             * or for the paths of the `json` option, HTML otherwise.
             *
             * @param int            $status
             * @param Throwable|null $exception
             *
             * @return object
             */
            public function response(int $status, $exception = null)
            {
                $request = $this->service('request');

                if (!is_null($this->renderer)) {
                    try {
                        $response = call_user_func($this->renderer, $status, $exception, $request);

                        if (is_object($response)) {
                            return $response;
                        }
                    } catch (Throwable $error) {
                        // the default renderer is used when the custom one fails
                        $this->report($error);
                    }
                }

                $title = $this->phrases[$status] ?? ($status >= 500 ? 'Server Error' : 'Error');
                // messages of exceptions with a status code below 500 are meant for the client
                $message = !is_null($exception) && ($this->debug || ($status < 500 && method_exists($exception, 'getStatusCode')))
                    ? $exception->getMessage()
                    : '';

                // validation errors, field => messages
                $fields = !is_null($exception) && method_exists($exception, 'getErrors') ? (array) $exception->getErrors() : [];

                $response = $this->service('response')->setStatus($status);

                if ($this->wantsJson($request)) {
                    if ($this->options['problem']) {
                        $problem = ['type' => 'about:blank', 'title' => $title, 'status' => $status];

                        if ('' !== $message) {
                            $problem['detail'] = $message;
                        }

                        // extension members
                        if (!empty($fields)) {
                            $problem['errors'] = $fields;
                        }

                        if ($this->debug && !is_null($exception)) {
                            $problem['exception'] = get_class($exception);
                            $problem['file'] = $exception->getFile().':'.$exception->getLine();
                            $problem['trace'] = explode("\n", $exception->getTraceAsString());
                        }

                        return $response
                            ->json($problem)
                            ->setHeader('Content-Type', 'application/problem+json');
                    }

                    $error = ['status' => $status, 'title' => $title];

                    if ('' !== $message) {
                        $error['message'] = $message;
                    }

                    if (!empty($fields)) {
                        $error['errors'] = $fields;
                    }

                    if ($this->debug && !is_null($exception)) {
                        $error['exception'] = get_class($exception);
                        $error['file'] = $exception->getFile().':'.$exception->getLine();
                        $error['trace'] = explode("\n", $exception->getTraceAsString());
                    }

                    return $response->json(['error' => $error]);
                }

                $e = function ($value) {
                    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
                };

                $details = '' === $message ? '' : '<p>'.$e($message).'</p>';

                if (!empty($fields)) {
                    $details .= '<ul>';

                    foreach ($fields as $messages) {
                        foreach ((array) $messages as $text) {
                            $details .= '<li>'.$e($text).'</li>';
                        }
                    }

                    $details .= '</ul>';
                }

                if ($this->debug && !is_null($exception)) {
                    $details .= sprintf(
                        '<p><code>%s</code> in <code>%s:%d</code></p><pre>%s</pre>',
                        $e(get_class($exception)),
                        $e($exception->getFile()),
                        $exception->getLine(),
                        $e($exception->getTraceAsString())
                    );
                }

                return $response
                    ->setHeader('Content-Type', 'text/html; charset=utf-8')
                    ->setBody(sprintf(
                        '<!doctype html><html><head><meta charset="utf-8"><title>%1$d %2$s</title>'
                        .'<style>body{font-family:sans-serif;margin:2em;color:#222}pre{overflow:auto;background:#f4f4f4;padding:1em}</style>'
                        .'</head><body><h1>%1$d %2$s</h1>%3$s</body></html>',
                        $status,
                        $e($title),
                        $details
                    ));
            }

            /**
             * Whether the error response of the request is JSON.
             *
             * @param object $request
             */
            private function wantsJson($request): bool
            {
                if (false !== stripos((string) $request->header('Accept', ''), 'json') || $request->isJson()) {
                    return true;
                }

                if (is_null($this->options['json'])) {
                    return false;
                }

                $base = empty($_SERVER['REQUEST_URI']) ? '' : quotemeta(rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\'));

                return (bool) preg_match('#^'.$base.$this->options['json'].'$#', $request->path());
            }

            /**
             * Send an error response, when the headers have already been sent only its body is sent.
             *
             * @param object $response
             */
            public function send($response)
            {
                $this->sent = true;

                if (!headers_sent()) {
                    $response->send();

                    return;
                }

                echo method_exists($response, 'body') ? $response->body() : '';
            }

            /**
             * Report an exception, using the logger service by default.
             *
             * @param Throwable $exception
             */
            public function report($exception)
            {
                $this->emit('error:reported', ['exception' => $exception]);

                if (!is_null($this->reporter)) {
                    call_user_func($this->reporter, $exception);

                    return;
                }

                if (!empty($this->deps['logger'])) {
                    $this->service('logger')->error('{class}: {text} in {file}:{line}', [
                        'class' => get_class($exception),
                        'text' => $exception->getMessage(),
                        'file' => $exception->getFile(),
                        'line' => $exception->getLine(),
                        'exception' => $exception,
                    ]);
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

            /**
             * Dispatch an event of the service, when the listener service can do it.
             */
            private function emit(string $name, array $data = [])
            {
                $listener = $this->deps['listener'] ?? null;

                if (is_object($listener) && method_exists($listener, 'emit')) {
                    $listener->emit($name, $data);
                }
            }
        };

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

        /**
         * Unique identifiers that can be generated by the application, without asking
         * the database: UUID versions 4 and 7 (RFC 9562) and ULID.
         *
         * Versions 7 of the UUID and the ULID start with the time in milliseconds, so the
         * database indexes keep them sorted by creation, and the identifiers generated by the same
         * process in the same millisecond are still in order.
         *
         *     $mf('ids')->uuid7(); // 018f4b0e-3a52-7c1e-9d3a-5b6f0a1c2d3e
         *     $mf('ids')->ulid();  // 01HX5QZ9T4W7XJ3KQ0M8V6N2RB
         */
        $deps['ids'] = new class () {
            /**
             * Milliseconds and counter of the last UUID version 7.
             *
             * @var int[]
             */
            private $uuid7 = [0, 0];

            /**
             * Milliseconds and randomness (as a binary string) of the last ULID.
             *
             * @var array
             */
            private $ulid = [0, ''];

            /**
             * Crockford's Base32 alphabet of the ULID.
             *
             * @var string
             */
            private $alphabet = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

            /**
             * Random UUID version 4: 122 random bits.
             */
            public function uuid4(): string
            {
                $bytes = random_bytes(16);
                $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x40);
                $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);

                return $this->format($bytes);
            }

            /**
             * UUID version 7: the time in milliseconds, a counter that keeps the identifiers of the same
             * millisecond in order, and random bits. It's the best choice for the primary keys of a database.
             */
            public function uuid7(): string
            {
                $time = (int) floor(microtime(true) * 1000);
                list($last, $counter) = $this->uuid7;

                if ($time > $last) {
                    // 11 bits: the counter has room to grow in the same millisecond
                    $counter = random_int(0, 0x7FF);
                } else {
                    // the clock went back, or the identifiers of this millisecond are over the counter: keep the order
                    $time = $last;
                    $counter = $counter + 1;

                    if ($counter > 0xFFF) {
                        ++$time;
                        $counter = random_int(0, 0x7FF);
                    }
                }

                $this->uuid7 = [$time, $counter];

                $bytes = substr(pack('J', $time), 2).pack('n', 0x7000 | $counter).random_bytes(8);
                $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);

                return $this->format($bytes);
            }

            /**
             * ULID: 26 characters of Crockford's Base32, the time in milliseconds and 80 random bits.
             * The identifiers of the same millisecond have the randomness incremented, so they're in order.
             */
            public function ulid(): string
            {
                $time = (int) floor(microtime(true) * 1000);
                list($last, $random) = $this->ulid;

                if ($time > $last || '' === $random) {
                    $random = random_bytes(10);
                } else {
                    $time = $last;

                    // add one to the 80 bits, a carry out of them is a new millisecond
                    $position = 9;

                    while ($position >= 0 && "\xFF" === $random[$position]) {
                        $random[$position--] = "\x00";
                    }

                    if ($position < 0) {
                        ++$time;
                        $random = random_bytes(10);
                    } else {
                        $random[$position] = chr(ord($random[$position]) + 1);
                    }
                }

                $this->ulid = [$time, $random];

                // 128 bits: 48 of time and 80 of randomness, 26 groups of 5 bits, the first has 3
                $bits = str_pad(decbin($time), 48, '0', STR_PAD_LEFT);

                foreach (str_split($random) as $byte) {
                    $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
                }

                $ulid = '';

                foreach (str_split(str_pad($bits, 130, '0', STR_PAD_LEFT), 5) as $group) {
                    $ulid .= $this->alphabet[bindec($group)];
                }

                return $ulid;
            }

            /**
             * Whether a value is a UUID (RFC 9562), the nil and max UUIDs included, any case.
             *
             * @param mixed          $value
             * @param int|int[]|null $version Accepted versions (1 to 8), any when null
             */
            public function isUuid($value, $version = null): bool
            {
                if (!is_string($value) || !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-([0-9a-f])[0-9a-f]{3}-([0-9a-f])[0-9a-f]{3}-[0-9a-f]{12}$/Di', $value, $match)) {
                    return false;
                }

                // the special values have no version
                if (in_array(strtolower($value), ['00000000-0000-0000-0000-000000000000', 'ffffffff-ffff-ffff-ffff-ffffffffffff'], true)) {
                    return is_null($version);
                }

                $number = hexdec($match[1]);

                // the variant of RFC 9562 and a version from 1 to 8
                if (!in_array(strtolower($match[2]), ['8', '9', 'a', 'b'], true) || $number < 1 || $number > 8) {
                    return false;
                }

                return is_null($version) || in_array($number, array_map('intval', (array) $version), true);
            }

            /**
             * Whether a value is a ULID: 26 characters of Crockford's Base32 (without I, L, O and U), any case,
             * not greater than the maximum of 128 bits.
             *
             * @param mixed $value
             */
            public function isUlid($value): bool
            {
                return is_string($value) && 1 === preg_match('/^[0-7][0-9A-HJKMNP-TV-Z]{25}$/Di', $value);
            }

            /**
             * Time in milliseconds of a UUID version 7 or a ULID.
             *
             * @param string $id
             *
             * @return int|null Null when it's another kind of identifier
             */
            public function time($id)
            {
                if ($this->isUuid($id, 7)) {
                    return (int) hexdec(substr(str_replace('-', '', $id), 0, 12));
                }

                if ($this->isUlid($id)) {
                    $time = 0;

                    foreach (str_split(strtoupper(substr($id, 0, 10))) as $char) {
                        $time = $time * 32 + strpos($this->alphabet, $char);
                    }

                    return $time;
                }

                return null;
            }

            /**
             * Format 16 bytes as a UUID.
             */
            private function format(string $bytes): string
            {
                $hex = bin2hex($bytes);

                return substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-'.substr($hex, 12, 4).'-'.substr($hex, 16, 4).'-'.substr($hex, 20, 12);
            }
        };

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

        $deps['listener'] = new class () {
            /**
             * @var callable[]
             */
            private $listeners = [];

            /**
             * Provide all relevant listeners with an event to process.
             *
             * @param object $event The object to process.
             *
             * @return object The Event that was passed, now modified by listeners.
             */
            public function dispatch($event)
            {
                $eventName = $this->getEventName($event);
                $listeners = $this->getListenersForEvent($event);

                foreach ($listeners as $listener) {
                    $event = $listener($event, $eventName, $this);
                }

                return $event;
            }

            /**
             * Dispatch an event made of a name and a payload, the values of the payload are its public properties
             * (`$event->user`), the name is `$event->name`. Used by the built-in services, see the wiki.
             *
             * @return object|null The event, null when nobody listens to it
             */
            public function emit(string $name, array $data = [])
            {
                if (empty($this->listeners[$name])) {
                    return null;
                }

                $event = new class ($name) extends stdClass {
                    public $name;

                    public function __construct(string $name)
                    {
                        $this->name = $name;
                    }

                    public function getCrystalEventName()
                    {
                        return $this->name;
                    }
                };

                foreach ($data as $key => $value) {
                    $event->{$key} = $value;
                }

                return $this->dispatch($event);
            }

            /**
             * Whether an event has listeners.
             */
            public function listening(string $eventName): bool
            {
                return !empty($this->listeners[$eventName]);
            }

            public function on(string $eventName, callable $callback)
            {
                if (empty($this->listeners[$eventName])) {
                    $this->listeners[$eventName] = [];
                }

                $this->listeners[$eventName][] = $callback;
            }

            public function off(string $eventName)
            {
                $this->listeners[$eventName] = [];
            }

            /**
             * @param object $event An event for which to return the relevant listeners.
             *
             * @return iterable<callable> An iterable (array, iterator, or generator) of callables. Each callable MUST be type-compatible with $event.
             */
            public function getListenersForEvent($event)
            {
                return $this->listeners[$this->getEventName($event)] ?? [];
            }

            private function getEventName($event)
            {
                if (!is_object($event)) {
                    return $event;
                }

                if (method_exists($event, 'getCrystalEventName')) {
                    return $event->getCrystalEventName();
                }

                if (method_exists($event, 'getEventName')) {
                    return $event->getEventName();
                }

                return get_class($event);
            }
        };

        // logger based on PSR-3
        // https://www.php-fig.org/psr/psr-3/
        $deps['logger'] = new class () {
            /**
             * Possible level values.
             */
            private $logLevels = [
                'emerg' => LOG_EMERG,
                'emergency' => LOG_EMERG,
                'alert' => LOG_ALERT,
                'crit' => LOG_CRIT,
                'critical' => LOG_CRIT,
                'err' => LOG_ERR,
                'error' => LOG_ERR,
                'warn' => LOG_WARNING,
                'warning' => LOG_WARNING,
                'notice' => LOG_NOTICE,
                'info' => LOG_INFO,
                'debug' => LOG_DEBUG,
            ];

            /**
             * Custom logger implementation, if defined.
             *
             * @var callable|null
             */
            private $implementation;

            /**
             * Additional context for every message.
             *
             * @var array
             */
            private $context = [];

            private function interpolate($message, array $context = [])
            {
                // build a replacement array with braces around the context keys
                $replace = [];

                foreach ($context as $key => $val) {
                    // check that the value can be cast to string
                    if (!is_array($val) && (!is_object($val) || method_exists($val, '__toString'))) {
                        $replace['{' . $key . '}'] = $val;
                    }
                }

                // interpolate replacement values into the message and return
                return strtr($message, $replace);
            }

            /**
             * Add shared context value.
             *
             * @param string $key
             * @param mixed  $value
             */
            public function addContext(string $key, $value)
            {
                $this->context[$key] = $value;
            }

            /**
             * Set all the shared context.
             *
             * @param array $context
             */
            public function setContext(array $context)
            {
                $this->context = $context;
            }

            /**
             * Get all the shared context.
             *
             * @return array
             */
            public function getContext(): array
            {
                return $this->context;
            }

            /**
             * Unset all the values in the shared context.
             */
            public function resetContext()
            {
                $this->context = [];
            }

            /**
             * Remove specific keys from the shared context.
             *
             * @param string $keys
             */
            public function unsetContext(string ...$keys)
            {
                foreach ($keys as $key) {
                    unset($this->context[$key]);
                }
            }

            /**
             * System is unusable.
             *
             * @param string $message
             * @param array  $context
             *
             * @return void
             */
            public function emergency($message, $context = [])
            {
                $this->log('emergency', $message, $context);
            }

            /**
             * Action must be taken immediately.
             *
             * Example: Entire website down, database unavailable, etc. This should
             * trigger the SMS alerts and wake you up.
             *
             * @param string $message
             * @param array  $context
             *
             * @return void
             */
            public function alert($message, $context = [])
            {
                $this->log('alert', $message, $context);
            }

            /**
             * Critical conditions.
             *
             * Example: Application component unavailable, unexpected exception.
             *
             * @param string $message
             * @param array  $context
             *
             * @return void
             */
            public function critical($message, $context = [])
            {
                $this->log('critical', $message, $context);
            }

            /**
             * Runtime errors that do not require immediate action but should typically
             * be logged and monitored.
             *
             * @param string $message
             * @param array  $context
             *
             * @return void
             */
            public function error($message, $context = [])
            {
                $this->log('error', $message, $context);
            }

            /**
             * Exceptional occurrences that are not errors.
             *
             * Example: Use of deprecated APIs, poor use of an API, undesirable things
             * that are not necessarily wrong.
             *
             * @param string $message
             * @param array  $context
             *
             * @return void
             */
            public function warning($message, $context = [])
            {
                $this->log('warning', $message, $context);
            }

            /**
             * Normal but significant events.
             *
             * @param string $message
             * @param array  $context
             *
             * @return void
             */
            public function notice($message, $context = [])
            {
                $this->log('notice', $message, $context);
            }

            /**
             * Interesting events.
             *
             * Example: User logs in, SQL logs.
             *
             * @param string $message
             * @param array  $context
             *
             * @return void
             */
            public function info($message, $context = [])
            {
                $this->log('info', $message, $context);
            }

            /**
             * Detailed debug information.
             *
             * @param string $message
             * @param array  $context
             *
             * @return void
             */
            public function debug($message, $context = [])
            {
                $this->log('debug', $message, $context);
            }

            /**
             * Logs with an arbitrary level.
             *
             * @param mixed  $level
             * @param string $message
             * @param array  $context
             *
             * @return void
             */
            public function log($level, $message, $context = [])
            {
                $context = array_merge($this->context, $context);
                $message = $this->interpolate($message, $context);

                if (!empty($this->implementation)) {
                    return call_user_func_array($this->implementation, [
                        $level,
                        $message,
                        $context
                    ]);
                }

                syslog(
                    $this->logLevels[strtolower($level)] ?? $level,
                    $message.' '.json_encode($context)
                );
            }

            /**
             * Sets a custom implementation instead of the default syslog.
             *
             * @param callable $implementation
             */
            public function setImplementation(callable $implementation)
            {
                $this->implementation = $implementation;
            }

            /**
             * Resets the implementation to the default one (using syslog).
             */
            public function resetImplementation()
            {
                $this->implementation = null;
            }
        };

        /**
         * Exposes a mailer object via $deps['mailer'] to compose and send emails.
         *
         * Messages are arrays supporting the keys:
         * from, to, cc, bcc, reply_to, subject, text, html, headers, attachments.
         *
         * Drivers: mail (default), smtp, custom.
         *
         * @see https://www.php.net/manual/en/function.mail.php
         * @see https://www.rfc-editor.org/rfc/rfc5321 (SMTP)
         * @see https://www.rfc-editor.org/rfc/rfc2045 (MIME)
         */
        $deps['mailer'] = new class ($deps) {
            /**
             * Dynamic set of dependencies, used to retrieve the listener service.
             *
             * @var array
             */
            private $deps;

            public function __construct(array &$deps = [])
            {
                $this->deps = &$deps;
            }

            /**
             * Active driver instance.
             *
             * @var object|null
             */
            private $driver;

            /**
             * Values merged into every message (e.g. a default "from").
             *
             * @var array
             */
            private $defaults = [];

            /**
             * Configure the mailer driver.
             *
             * Built-in drivers:
             *   setDriver('mail')          — PHP mail() function (default)
             *   setDriver('smtp', $config) — SMTP server, $config keys:
             *                                host, port, username, password,
             *                                encryption (null|'ssl'|'tls'), timeout
             *
             * Custom driver (must implement send):
             *   setDriver($customObject)
             *
             * Drivers receive the composed message as an array with the keys:
             * from, recipients, subject, headers and body.
             *
             * @param  string|object             $driver Driver name or custom driver object
             * @param  mixed                     $config Driver-specific configuration
             * @throws \InvalidArgumentException If driver is unknown or configuration is invalid
             * @throws \RuntimeException         If driver cannot be initialised
             */
            public function setDriver($driver, $config = null)
            {
                if (is_object($driver)) {
                    if (!method_exists($driver, 'send')) {
                        throw new \InvalidArgumentException('Custom driver is missing method: send');
                    }

                    $this->driver = $driver;

                    return;
                }

                switch ($driver) {
                    case 'mail':
                        if (!function_exists('mail')) {
                            throw new \RuntimeException('The mail() function is not available');
                        }

                        $this->driver = new class () {
                            public function send(array $message)
                            {
                                $headers = $message['headers'];
                                $to = $headers['To'] ?? 'undisclosed-recipients:;';
                                $subject = $headers['Subject'];

                                // mail() adds "To" and "Subject" by itself
                                unset($headers['To'], $headers['Subject']);

                                $raw = '';

                                foreach ($headers as $name => $value) {
                                    $raw .= $name.': '.$value."\r\n";
                                }

                                // the envelope sender is required by some MTAs to avoid spoofing warnings
                                return mail($to, $subject, $message['body'], rtrim($raw), '-f'.$message['from']);
                            }
                        };

                        break;

                    case 'smtp':
                        if (!is_array($config) || empty($config['host'])) {
                            throw new \InvalidArgumentException(
                                'smtp driver requires an array with at least the "host" key as second argument'
                            );
                        }

                        $config = array_merge([
                            'port' => 25,
                            'username' => null,
                            'password' => null,
                            'encryption' => null,
                            'timeout' => 30,
                        ], $config);

                        if (!in_array($config['encryption'], [null, 'ssl', 'tls'], true)) {
                            throw new \InvalidArgumentException('Unknown SMTP encryption: '.$config['encryption']);
                        }

                        if (null !== $config['encryption'] && !extension_loaded('openssl')) {
                            throw new \RuntimeException('The openssl extension is required for SMTP encryption');
                        }

                        $this->driver = new class ($config) {
                            private $config;

                            private $socket;

                            public function __construct(array $config)
                            {
                                $this->config = $config;
                            }

                            public function send(array $message)
                            {
                                $config = $this->config;
                                $transport = 'ssl' === $config['encryption'] ? 'ssl' : 'tcp';

                                $this->socket = @stream_socket_client(
                                    $transport.'://'.$config['host'].':'.$config['port'],
                                    $errno,
                                    $errstr,
                                    $config['timeout']
                                );

                                if (false === $this->socket) {
                                    throw new \RuntimeException(sprintf('SMTP connection failed: %s (%d)', $errstr, $errno));
                                }

                                stream_set_timeout($this->socket, $config['timeout']);

                                try {
                                    $this->expect(220);

                                    // the domain of the sender identifies the client
                                    $client = substr(strrchr($message['from'], '@'), 1);
                                    $this->command('EHLO '.$client, 250);

                                    if ('tls' === $config['encryption']) {
                                        $this->command('STARTTLS', 220);

                                        if (!stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                                            throw new \RuntimeException('SMTP STARTTLS negotiation failed');
                                        }

                                        // capabilities must be requested again after the TLS handshake
                                        $this->command('EHLO '.$client, 250);
                                    }

                                    if (null !== $config['username']) {
                                        $this->command('AUTH LOGIN', 334);
                                        $this->command(base64_encode($config['username']), 334);
                                        $this->command(base64_encode((string) $config['password']), 235);
                                    }

                                    $this->command('MAIL FROM:<'.$message['from'].'>', 250);

                                    foreach ($message['recipients'] as $recipient) {
                                        $this->command('RCPT TO:<'.$recipient.'>', [250, 251]);
                                    }

                                    $this->command('DATA', 354);

                                    $raw = '';

                                    foreach ($message['headers'] as $name => $value) {
                                        $raw .= $name.': '.$value."\r\n";
                                    }

                                    $raw .= "\r\n".$message['body'];

                                    // dot-stuffing, lines starting with a dot must be escaped
                                    // https://www.rfc-editor.org/rfc/rfc5321#section-4.5.2
                                    $raw = preg_replace('/^\./m', '..', $raw);

                                    $this->command($raw."\r\n.", 250);
                                    $this->command('QUIT', 221);
                                } finally {
                                    fclose($this->socket);
                                }

                                return true;
                            }

                            /**
                             * Write a command and check the response code.
                             *
                             * @param string    $command
                             * @param int|int[] $expected
                             */
                            private function command(string $command, $expected)
                            {
                                fwrite($this->socket, $command."\r\n");

                                return $this->expect($expected);
                            }

                            /**
                             * Read a (multiline) response and check its code.
                             *
                             * @param int|int[] $expected
                             *
                             * @throws \RuntimeException If the code isn't the expected one
                             *
                             * @return string
                             */
                            private function expect($expected)
                            {
                                $response = '';

                                // multiline responses use a dash after the code, e.g. "250-SIZE"
                                while (false !== ($line = fgets($this->socket, 515))) {
                                    $response .= $line;

                                    if (!isset($line[3]) || '-' !== $line[3]) {
                                        break;
                                    }
                                }

                                if (!in_array((int) substr($response, 0, 3), (array) $expected, true)) {
                                    throw new \RuntimeException('Unexpected SMTP response: '.trim($response));
                                }

                                return $response;
                            }
                        };

                        break;

                    default:
                        throw new \InvalidArgumentException("Unknown mailer driver: $driver");
                }
            }

            /**
             * Set values merged into every message, e.g. ['from' => 'noreply@example.com'].
             *
             * @param array $defaults
             */
            public function setDefaults(array $defaults)
            {
                $this->defaults = $defaults;
            }

            /**
             * Compose and send a message.
             *
             * Addresses (from, to, cc, bcc, reply_to) can be a string ('a@example.com'),
             * a list of strings or an associative array (['a@example.com' => 'Name']).
             * Attachments can be file paths or arrays with the keys
             * path or content, name and type.
             *
             * @param  array                     $message
             * @return bool                      Success, as reported by the driver
             * @throws \InvalidArgumentException If the message is invalid
             */
            public function send(array $message)
            {
                if (null === $this->driver) {
                    $this->setDriver('mail');
                }

                $composed = $this->compose($message);
                $sent = (bool) $this->driver->send($composed);

                $this->emit('mailer:sent', ['message' => $message, 'sent' => $sent]);

                return $sent;
            }

            /**
             * Build the message headers and the MIME body without sending it.
             *
             * @param  array                     $message
             * @return array                     from, recipients, subject, headers and body
             * @throws \InvalidArgumentException If the message is invalid
             */
            public function compose(array $message)
            {
                $message = array_merge([
                    'from' => null,
                    'to' => [],
                    'cc' => [],
                    'bcc' => [],
                    'reply_to' => [],
                    'subject' => '',
                    'text' => null,
                    'html' => null,
                    'headers' => [],
                    'attachments' => [],
                ], $this->defaults, $message);

                // normalizes addresses to email => name, rejecting invalid ones
                $normalize = function ($addresses, string $field) {
                    $result = [];

                    foreach ((array) $addresses as $key => $value) {
                        list($email, $name) = is_string($key) ? [$key, (string) $value] : [(string) $value, ''];

                        if (false === filter_var($email, FILTER_VALIDATE_EMAIL)) {
                            throw new \InvalidArgumentException(sprintf('Invalid "%s" address: %s', $field, $email));
                        }

                        $result[$email] = $name;
                    }

                    return $result;
                };

                // header values containing line breaks would allow headers injection
                $safe = function ($value, string $field) {
                    if (preg_match('/[\r\n]/', (string) $value)) {
                        throw new \InvalidArgumentException(sprintf('Invalid line break in "%s"', $field));
                    }

                    return (string) $value;
                };

                // non-ASCII values are encoded as described in RFC 2047
                $encode = function (string $value) {
                    return preg_match('/[^\x20-\x7e]/', $value)
                        ? '=?UTF-8?B?'.base64_encode($value).'?='
                        : $value;
                };

                $format = function (array $addresses) use ($encode, $safe) {
                    $formatted = [];

                    foreach ($addresses as $email => $name) {
                        $name = $safe($name, 'name');
                        $formatted[] = '' === $name
                            ? $email
                            : (preg_match('/[^\x20-\x7e]/', $name) ? $encode($name) : '"'.addcslashes($name, '"\\').'"').' <'.$email.'>';
                    }

                    return implode(', ', $formatted);
                };

                $from = $normalize($message['from'], 'from');

                if (1 !== count($from)) {
                    throw new \InvalidArgumentException('Exactly one "from" address is required');
                }

                $to = $normalize($message['to'], 'to');
                $cc = $normalize($message['cc'], 'cc');
                $bcc = $normalize($message['bcc'], 'bcc');
                $replyTo = $normalize($message['reply_to'], 'reply_to');
                $recipients = array_keys(array_merge($to, $cc, $bcc));

                if (empty($recipients)) {
                    throw new \InvalidArgumentException('At least one recipient is required');
                }

                if (null === $message['text'] && null === $message['html']) {
                    throw new \InvalidArgumentException('Message requires a "text" or "html" body');
                }

                $sender = key($from);

                $headers = [
                    'Date' => date('r'),
                    'From' => $format($from),
                ];

                if ($to) {
                    $headers['To'] = $format($to);
                }

                if ($cc) {
                    $headers['Cc'] = $format($cc);
                }

                if ($replyTo) {
                    $headers['Reply-To'] = $format($replyTo);
                }

                $headers['Subject'] = $encode($safe($message['subject'], 'subject'));
                $headers['Message-ID'] = sprintf('<%s@%s>', bin2hex(random_bytes(16)), substr(strrchr($sender, '@'), 1));
                $headers['MIME-Version'] = '1.0';

                foreach ($message['headers'] as $name => $value) {
                    if (!preg_match('/^[!-9;-~]+$/', $name)) {
                        throw new \InvalidArgumentException(sprintf('Invalid header name: %s', $name));
                    }

                    $headers[$name] = $safe($value, $name);
                }

                // each part is a [headers, body] pair, bodies use CRLF line endings
                $part = function (string $type, string $content) {
                    $content = preg_replace('/\r\n?|\n/', "\r\n", $content);

                    return [
                        'Content-Type: '.$type.'; charset=UTF-8'."\r\n".'Content-Transfer-Encoding: quoted-printable',
                        quoted_printable_encode($content),
                    ];
                };

                $multipart = function (string $subtype, array $parts) {
                    $boundary = '=_'.bin2hex(random_bytes(12));
                    $body = '';

                    foreach ($parts as $item) {
                        $body .= '--'.$boundary."\r\n".$item[0]."\r\n\r\n".$item[1]."\r\n";
                    }

                    return [
                        'Content-Type: multipart/'.$subtype.'; boundary="'.$boundary.'"',
                        $body.'--'.$boundary.'--',
                    ];
                };

                $alternatives = [];

                if (null !== $message['text']) {
                    $alternatives[] = $part('text/plain', (string) $message['text']);
                }

                if (null !== $message['html']) {
                    $alternatives[] = $part('text/html', (string) $message['html']);
                }

                $content = 1 === count($alternatives) ? $alternatives[0] : $multipart('alternative', $alternatives);

                if (!empty($message['attachments'])) {
                    $parts = [$content];

                    foreach ((array) $message['attachments'] as $attachment) {
                        if (is_string($attachment)) {
                            $attachment = ['path' => $attachment];
                        }

                        if (isset($attachment['path'])) {
                            if (!is_file($attachment['path']) || !is_readable($attachment['path'])) {
                                throw new \InvalidArgumentException(sprintf('Attachment not readable: %s', $attachment['path']));
                            }

                            $attachment['content'] = file_get_contents($attachment['path']);
                            $attachment['name'] = $attachment['name'] ?? basename($attachment['path']);
                        }

                        if (!isset($attachment['content'], $attachment['name'])) {
                            throw new \InvalidArgumentException('Attachments require a "path" or both "content" and "name"');
                        }

                        $name = $encode($safe($attachment['name'], 'attachment name'));
                        $type = $safe($attachment['type'] ?? 'application/octet-stream', 'attachment type');

                        $parts[] = [
                            'Content-Type: '.$type.'; name="'.$name.'"'."\r\n"
                            .'Content-Transfer-Encoding: base64'."\r\n"
                            .'Content-Disposition: attachment; filename="'.$name.'"',
                            rtrim(chunk_split(base64_encode($attachment['content']), 76, "\r\n")),
                        ];
                    }

                    $content = $multipart('mixed', $parts);
                }

                // the content headers of the root part become message headers
                foreach (explode("\r\n", $content[0]) as $line) {
                    list($name, $value) = explode(': ', $line, 2);
                    $headers[$name] = $value;
                }

                return [
                    'from' => $sender,
                    'recipients' => $recipients,
                    'subject' => (string) $message['subject'],
                    'headers' => $headers,
                    'body' => $content[1],
                ];
            }

            /**
             * Dispatch an event of the service, when the listener service can do it.
             */
            private function emit(string $name, array $data = [])
            {
                $listener = $this->deps['listener'] ?? null;

                if (is_object($listener) && method_exists($listener, 'emit')) {
                    $listener->emit($name, $data);
                }
            }
        };

        /**
         * Middlewares wrapping route callbacks.
         *
         * A middleware receives the request and the next handler, it returns a response:
         *
         *     function ($request, callable $next) {
         *         $response = $next();
         *         $response->setHeader('X-Frame-Options', 'DENY');
         *
         *         return $response;
         *     }
         *
         * `$next()` always returns a response: when the callback doesn't return one,
         * its output is used as the body. In that case, unless a middleware returns
         * another response, the next route callbacks are still invoked.
         */
        $deps['middleware'] = new class ($deps) {
            /**
             * Dynamic set of dependencies, used to retrieve the request and response services.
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
             * Wrap a route callback with middlewares, the first one is the outermost.
             *
             * @param callable $callback       Route callback
             * @param callable ...$middlewares Middlewares
             *
             * @return callable
             */
            public function wrap(callable $callback, callable ...$middlewares)
            {
                return new class ($this->deps, $callback, $middlewares) {
                    private $deps;
                    private $callback;
                    private $middlewares;

                    public function __construct(array &$deps, callable $callback, array $middlewares)
                    {
                        $this->deps = &$deps;
                        $this->callback = $callback;
                        $this->middlewares = $middlewares;
                    }

                    public function __invoke(...$args)
                    {
                        $request = $this->service('request');

                        // response created from the output of a callback not returning one
                        $implicit = null;
                        $status = 200;

                        $handler = function () use ($args, &$implicit, &$status) {
                            ob_start();

                            try {
                                $result = call_user_func_array($this->callback, $args);
                            } catch (Throwable $exception) {
                                ob_end_flush();

                                throw $exception;
                            }

                            $output = ob_get_clean();

                            // arrays are JSON responses, like for the router
                            if (is_array($result) || $result instanceof JsonSerializable) {
                                $result = $this->service('response')->json($result);
                            }

                            if (is_object($result) && method_exists($result, 'send')) {
                                if ('' !== $output && method_exists($result, 'body') && method_exists($result, 'setBody')) {
                                    $result->setBody($output.$result->body());
                                }

                                return $result;
                            }

                            $status = is_int(http_response_code()) ? http_response_code() : 200;
                            $implicit = $this->service('response')
                                ->setStatus($status)
                                ->setBody($output);

                            return $implicit;
                        };

                        foreach (array_reverse($this->middlewares) as $middleware) {
                            $handler = function () use ($middleware, $request, $handler) {
                                return call_user_func($middleware, $request, $handler);
                            };
                        }

                        $response = $handler();

                        if (!is_null($implicit) && (!is_object($response) || $response === $implicit)) {
                            // the callback didn't return a response: the next callbacks aren't skipped
                            if ($implicit->status() === $status && empty($implicit->headers()) && empty($implicit->cookies())) {
                                // unchanged by the middlewares
                                echo $implicit->body();
                            } else {
                                $implicit->send();
                            }

                            return null;
                        }

                        return $response;
                    }

                    /**
                     * Wrapped callback, used by the router to read the parameters names.
                     */
                    public function getCrystalCallable()
                    {
                        return is_object($this->callback) && method_exists($this->callback, 'getCrystalCallable')
                            ? $this->callback->getCrystalCallable()
                            : $this->callback;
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
            }
        };

        /**
         * Database migrations built on top of the database service.
         *
         * Migrations are identified by a version string and sorted using the
         * natural order algorithm, so both `1`, `2`, `10` and timestamps
         * like `20240101120000_create_users` are supported.
         * Applied versions are tracked in a dedicated table (`crystal_migrations`
         * by default) created on first use.
         *
         * @see https://www.php.net/manual/en/function.strnatcmp.php
         */
        $deps['migrations'] = new class ($deps) {
            /**
             * Dynamic set of dependencies, used to retrieve the database service.
             *
             * @var array
             */
            private $deps;

            /**
             * Registered migrations, version => ['up' => callable, 'down' => callable|null].
             *
             * @var array
             */
            private $migrations = [];

            /**
             * Table used to track applied migrations.
             *
             * @var string
             */
            private $table = 'crystal_migrations';

            /**
             * @param array $deps Dynamic set of dependencies.
             */
            public function __construct(array &$deps = [])
            {
                $this->deps = &$deps;
            }

            /**
             * Change the table used to track applied migrations.
             */
            public function setTable(string $table)
            {
                $this->table = $table;
            }

            /**
             * Register a migration.
             *
             * Both callbacks receive the database service as first argument.
             *
             * @param string        $version Unique identifier of the migration
             * @param callable      $up      Callback applying the changes
             * @param callable|null $down    Callback reverting the changes
             *
             * @throws \InvalidArgumentException If the version is already registered or down isn't callable
             */
            public function add(string $version, callable $up, $down = null)
            {
                if (!is_null($down) && !is_callable($down)) {
                    throw new \InvalidArgumentException(sprintf('Migration "%s" down callback is not callable', $version));
                }

                if (isset($this->migrations[$version])) {
                    throw new \InvalidArgumentException(sprintf('Migration "%s" already registered', $version));
                }

                $this->migrations[$version] = [
                    'up' => $up,
                    'down' => $down,
                ];

                uksort($this->migrations, 'strnatcmp');
            }

            /**
             * Register all the migrations found in a directory.
             *
             * Each `*.php` file is a migration, the file name (without extension)
             * is the version and the file must return a callable (the `up` callback)
             * or an array with `up` and `down` keys.
             *
             * @throws \InvalidArgumentException If the directory or a migration is invalid
             */
            public function load(string $directory)
            {
                if (!is_dir($directory)) {
                    throw new \InvalidArgumentException(sprintf('Migrations directory not found: %s', $directory));
                }

                foreach (glob(rtrim($directory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'*.php') as $file) {
                    $migration = require $file;

                    if (is_callable($migration)) {
                        $migration = ['up' => $migration];
                    }

                    if (!is_array($migration) || !isset($migration['up']) || !is_callable($migration['up'])) {
                        throw new \InvalidArgumentException(sprintf('Invalid migration file: %s', $file));
                    }

                    $this->add(basename($file, '.php'), $migration['up'], $migration['down'] ?? null);
                }
            }

            /**
             * List of applied versions, in the order they should be reverted.
             *
             * @return string[]
             */
            public function applied(): array
            {
                $this->createTable();

                $versions = array_column($this->database()->select($this->table, 'version'), 'version');

                usort($versions, 'strnatcmp');

                return $versions;
            }

            /**
             * List of registered versions not applied yet.
             *
             * @return string[]
             */
            public function pending(): array
            {
                // numeric versions are converted to integers when used as array keys
                $registered = array_map('strval', array_keys($this->migrations));

                return array_values(array_diff($registered, $this->applied()));
            }

            /**
             * Apply pending migrations, up to the target version (included) if provided.
             *
             * Each migration runs in a transaction, on failure its changes are
             * reverted (when supported by the database) and the migration
             * isn't marked as applied.
             *
             * @param string|null $target Last version to apply
             *
             * @return string[] Applied versions
             */
            public function migrate($target = null): array
            {
                $applied = [];

                foreach ($this->pending() as $version) {
                    if (!is_null($target) && strnatcmp($version, $target) > 0) {
                        break;
                    }

                    $this->run($version, 'up');
                    $applied[] = $version;
                }

                return $applied;
            }

            /**
             * Revert the latest applied migrations.
             *
             * @param int $steps Number of migrations to revert
             *
             * @throws \RuntimeException If a migration isn't registered or can't be reverted
             *
             * @return string[] Reverted versions
             */
            public function rollback(int $steps = 1): array
            {
                $versions = array_slice(array_reverse($this->applied()), 0, max(0, $steps));

                foreach ($versions as $version) {
                    if (!isset($this->migrations[$version])) {
                        throw new \RuntimeException(sprintf('Migration "%s" is not registered', $version));
                    }

                    if (is_null($this->migrations[$version]['down'])) {
                        throw new \RuntimeException(sprintf('Migration "%s" can\'t be reverted', $version));
                    }

                    $this->run($version, 'down');
                }

                return $versions;
            }

            /**
             * Execute a migration direction and update the tracking table.
             */
            private function run(string $version, string $direction)
            {
                $db = $this->database();

                $db->beginTransaction();

                try {
                    call_user_func($this->migrations[$version][$direction], $db);

                    if ('up' === $direction) {
                        $db->create($this->table, [
                            'version' => $version,
                            'applied_at' => time(),
                        ]);
                    } else {
                        $db->delete($this->table, $version, 'version');
                    }

                    // some databases (e.g. MySQL) implicitly commit on DDL statements
                    if ($db->inTransaction()) {
                        $db->commit();
                    }

                    $this->emit('up' === $direction ? 'migrations:migrated' : 'migrations:rolledback', ['version' => $version]);
                } catch (Throwable $exception) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }

                    throw $exception;
                }
            }

            /**
             * Create the tracking table if it doesn't exist.
             */
            private function createTable()
            {
                $database = $this->database();
                $database->query(sprintf(
                    'CREATE TABLE IF NOT EXISTS %s (version VARCHAR(255) NOT NULL PRIMARY KEY, applied_at INT NOT NULL)',
                    $database->quoteIdentifier($this->table)
                ));
            }

            /**
             * Retrieve the database service, it can be replaced at runtime.
             *
             * @return object
             */
            private function database()
            {
                $database = $this->deps['database'];

                return is_callable($database)
                    ? call_user_func($database)
                    : $database;
            }

            /**
             * Dispatch an event of the service, when the listener service can do it.
             */
            private function emit(string $name, array $data = [])
            {
                $listener = $this->deps['listener'] ?? null;

                if (is_object($listener) && method_exists($listener, 'emit')) {
                    $listener->emit($name, $data);
                }
            }
        };

        /**
         * Pagination of database rows, the page is read from the `page` query string value.
         *
         * Results are arrays with the rows (`data`), the counts (`meta`) and the URLs
         * of the other pages (`links`), sent as JSON with the `Link` header by `response()`.
         *
         * @link https://www.rfc-editor.org/rfc/rfc8288 (Link header)
         */
        $deps['paginator'] = new class ($deps) {
            /**
             * Dynamic set of dependencies, used to retrieve the database, request and response services.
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
             * Rows of the current page, the conditions and the order are the ones of `database->select()`.
             *
             * @param string                    $table
             * @param array|integer|string|null $where
             * @param string|null               $order   Use a unique order, so rows don't move between pages
             * @param int                       $perPage Rows of each page
             * @param array|string              $fields
             *
             * @throws InvalidArgumentException If rows of each page are less than 1
             */
            public function paginate(string $table, $where = null, $order = null, int $perPage = 15, $fields = '*'): array
            {
                if ($perPage < 1) {
                    throw new InvalidArgumentException('Rows of each page must be at least 1.');
                }

                $database = $this->service('database');
                $page = $this->page();
                $total = (int) $database->select($table, 'COUNT(*) AS total', $where)[0]['total'];
                $pages = max(1, (int) ceil($total / $perPage));

                // pages after the last one are empty
                $data = $page > $pages ? [] : $database->select($table, $fields, $where, $order, sprintf('%d OFFSET %d', $perPage, ($page - 1) * $perPage));

                return [
                    'data' => $data,
                    'meta' => [
                        'page' => $page,
                        'per_page' => $perPage,
                        'total' => $total,
                        'pages' => $pages,
                    ],
                    'links' => [
                        'first' => $this->url(1),
                        'prev' => $page > 1 ? $this->url(min($page - 1, $pages)) : null,
                        'next' => $page < $pages ? $this->url($page + 1) : null,
                        'last' => $this->url($pages),
                    ],
                ];
            }

            /**
             * JSON response of a page, with the `Link` header.
             */
            public function response(array $result)
            {
                $links = [];

                foreach ($result['links'] ?? [] as $rel => $url) {
                    if (!is_null($url)) {
                        $links[] = sprintf('<%s>; rel="%s"', $url, $rel);
                    }
                }

                $response = $this->service('response')->json($result);

                return empty($links) ? $response : $response->setHeader('Link', implode(', ', $links));
            }

            /**
             * Current page, 1 when missing or invalid.
             */
            public function page(): int
            {
                $page = $this->service('request')->query('page');

                return is_string($page) ? (int) filter_var($page, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'default' => 1]]) : 1;
            }

            /**
             * URL of a page, the other query string values are kept.
             */
            public function url(int $page): string
            {
                $request = $this->service('request');
                $query = array_replace($request->query(), ['page' => $page]);

                return $request->path().'?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986);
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

        /**
         * Background jobs stored in the database, processed by a worker.
         *
         * Jobs are identified by a name and receive a payload (an array, stored as
         * JSON), the handlers are registered with `handle()` and a worker, like a
         * command line script run by cron, processes the jobs with `work()`.
         * Failed jobs are retried after a delay and kept after the last attempt.
         * The table (`crystal_jobs` by default) is created on first use.
         */
        $deps['queue'] = new class ($deps) {
            /**
             * Dynamic set of dependencies, used to retrieve the database service.
             *
             * @var array
             */
            private $deps;

            /**
             * Handlers, job name => callable.
             *
             * @var callable[]
             */
            private $handlers = [];

            /**
             * Options of the handlers, job name => `tries` and `backoff`.
             *
             * @var array[]
             */
            private $handlerOptions = [];

            /**
             * Options, see `configure()`.
             *
             * @var array
             */
            private $options = [
                'table' => 'crystal_jobs',
                'tries' => 3,
                'backoff' => 60,
                'retry_after' => 300,
            ];

            /**
             * Whether the table exists.
             *
             * @var bool
             */
            private $ready = false;

            /**
             * @param array $deps Dynamic set of dependencies.
             */
            public function __construct(array &$deps = [])
            {
                $this->deps = &$deps;
            }

            /**
             * Change the options.
             *
             * Options:
             * - table: table of the jobs
             * - tries: attempts before a job is marked as failed
             * - backoff: seconds waited before a new attempt, multiplied by the attempts already made, or a list
             *   with the seconds of each attempt (`[10, 60, 300]`, the last one is used for the next attempts)
             * - retry_after: seconds after which a job taken by a worker that never finished it is processed again
             *
             * @throws InvalidArgumentException For unknown options
             */
            public function configure(array $options)
            {
                $unknown = array_diff_key($options, $this->options);

                if (!empty($unknown)) {
                    throw new InvalidArgumentException(sprintf('Unknown queue options: %s.', implode(', ', array_keys($unknown))));
                }

                $this->options = $options + $this->options;
                $this->ready = false;
            }

            /**
             * Register the handler of a job, it receives the payload and the job
             * (id, queue, name and attempts) and can throw an exception to fail.
             *
             * @param array $options `tries` and `backoff` of this job, instead of the ones of `configure()`
             */
            public function handle(string $job, callable $handler, array $options = [])
            {
                $unknown = array_diff_key($options, ['tries' => 1, 'backoff' => 1]);

                if (!empty($unknown)) {
                    throw new InvalidArgumentException(sprintf('Unknown job options: %s.', implode(', ', array_keys($unknown))));
                }

                $this->handlers[$job] = $handler;
                $this->handlerOptions[$job] = $options;
            }

            /**
             * Add a job to a queue.
             *
             * @param string $job     Name of the job, the one of its handler
             * @param array  $payload Data of the job, it must be encodable as JSON
             * @param int    $delay   Seconds to wait before the job can be processed
             * @param string $queue   Name of the queue
             *
             * @throws InvalidArgumentException When the payload can't be encoded
             *
             * @return string Id of the job
             */
            public function push(string $job, array $payload = [], int $delay = 0, string $queue = 'default'): string
            {
                $encoded = $this->encode($payload);

                $now = time();
                $id = sprintf('%010d%06d%s', $now, (int) (fmod(microtime(true), 1) * 1000000), bin2hex(random_bytes(3)));

                return $this->ensured(function () use ($id, $job, $encoded, $delay, $queue) {
                    return $this->insert($id, $job, $encoded, $delay, $queue);
                });
            }

            /**
             * Add a job unless the same one (same name, payload and queue) is already waiting, or failed
             * and not retried or forgotten: a double click or a repeated webhook queue it once.
             *
             * @return string Id of the job, the one of the existing job when there is one
             */
            public function pushUnique(string $job, array $payload = [], int $delay = 0, string $queue = 'default'): string
            {
                $encoded = $this->encode($payload);

                // 40 characters, the size of the id column
                $id = 'u'.substr(sha1(json_encode([$queue, $job, $encoded])), 0, 39);

                return $this->ensured(function () use ($id, $job, $encoded, $delay, $queue) {
                    if (!is_null($this->service('database')->read($this->options['table'], $id))) {
                        return $id;
                    }

                    try {
                        return $this->insert($id, $job, $encoded, $delay, $queue);
                    } catch (PDOException $exception) {
                        // another process added it in the meantime
                        if (!is_null($this->service('database')->read($this->options['table'], $id))) {
                            return $id;
                        }

                        throw $exception;
                    }
                });
            }

            /**
             * Add many jobs at once: all of them or none.
             *
             * @param array[] $jobs  Each one is `[$job, $payload, $delay]`, the payload and the delay are optional
             * @param string  $queue Name of the queue
             *
             * @return string[] Ids of the jobs, in the same order
             */
            public function pushMany(array $jobs, string $queue = 'default'): array
            {
                $this->prepare();

                return $this->service('database')->transactional(function () use ($jobs, $queue) {
                    $ids = [];

                    foreach ($jobs as $job) {
                        $job = array_values((array) $job);
                        $ids[] = $this->push((string) $job[0], (array) ($job[1] ?? []), (int) ($job[2] ?? 0), $queue);
                    }

                    return $ids;
                });
            }

            /**
             * Process the jobs of a queue that are ready, the oldest first.
             *
             * @param string|string[] $queue   Name of the queue, or the names of many in order of priority: a job of
             *                                 the first queue is always taken before the ones of the next queues
             * @param int             $max     Maximum number of jobs, 0 for no limit
             * @param int             $seconds Seconds after which no new job is taken, 0 for no limit
             *
             * @return int Number of jobs taken, including the ones that failed
             */
            public function work($queue = 'default', int $max = 0, int $seconds = 0): int
            {
                $this->prepare();

                $started = time();
                $count = 0;

                while ((0 === $max || $count < $max) && (0 === $seconds || time() - $started < $seconds)) {
                    $job = null;

                    foreach ((array) $queue as $name) {
                        $job = $this->reserve((string) $name);

                        if (!is_null($job)) {
                            break;
                        }
                    }

                    if (is_null($job)) {
                        break;
                    }

                    ++$count;
                    $this->process($job);
                }

                return $count;
            }

            /**
             * Number of the jobs of a queue that aren't failed.
             */
            public function size(string $queue = 'default'): int
            {
                $this->prepare();

                $rows = $this->service('database')->query(
                    sprintf('SELECT COUNT(*) AS total FROM %s WHERE queue_name = ? AND failed_at IS NULL', $this->table()),
                    [$queue]
                );

                return (int) $rows[0]['total'];
            }

            /**
             * Failed jobs, the oldest first, with their `error`.
             *
             * @return array[]
             */
            public function failed(): array
            {
                $this->prepare();

                return $this->service('database')->query(
                    sprintf('SELECT * FROM %s WHERE failed_at IS NOT NULL ORDER BY failed_at, id', $this->table())
                );
            }

            /**
             * Put a failed job back in its queue, with no attempts made.
             *
             * @return bool Whether the job was failed
             */
            public function retry(string $id): bool
            {
                $this->prepare();

                $job = $this->service('database')->read($this->options['table'], $id);

                if (is_null($job) || is_null($job['failed_at'])) {
                    return false;
                }

                $this->service('database')->query(
                    sprintf(
                        'UPDATE %s SET failed_at = NULL, error = NULL, attempts = 0, reserved_at = NULL, reservation = NULL, available_at = ? WHERE id = ?',
                        $this->table()
                    ),
                    [time(), $id]
                );

                return true;
            }

            /**
             * Delete a job, failed or not.
             */
            public function forget(string $id)
            {
                $this->prepare();

                $this->service('database')->delete($this->options['table'], $id);
            }

            /**
             * Take the next job of a queue: only one worker can reserve a job.
             *
             * @return array|null
             */
            private function reserve(string $queue)
            {
                $database = $this->service('database');
                $now = time();
                $available = 'failed_at IS NULL AND available_at <= ? AND (reserved_at IS NULL OR reserved_at <= ?)';
                $params = [$now, $now - $this->options['retry_after']];

                while (true) {
                    $rows = $database->query(
                        sprintf('SELECT * FROM %s WHERE queue_name = ? AND %s ORDER BY available_at, id LIMIT 1', $this->table(), $available),
                        array_merge([$queue], $params)
                    );

                    if (empty($rows)) {
                        return null;
                    }

                    $job = $rows[0];

                    // a job that stopped its worker (fatal error, time limit) never reaches the catch of process(): after the last
                    // attempt it's failed here, or it would be taken again forever
                    if (!is_null($job['reserved_at']) && (int) $job['attempts'] >= $this->tries($job['job_name'])) {
                        $database->query(
                            sprintf('UPDATE %s SET failed_at = ?, error = ?, reserved_at = NULL, reservation = NULL WHERE id = ? AND reserved_at = ? AND failed_at IS NULL', $this->table()),
                            [$now, 'The worker stopped before the job finished.', $job['id'], $job['reserved_at']]
                        );

                        continue;
                    }

                    $token = bin2hex(random_bytes(8));

                    $database->query(
                        sprintf('UPDATE %s SET reserved_at = ?, reservation = ?, attempts = attempts + 1 WHERE id = ? AND %s', $this->table(), $available),
                        array_merge([$now, $token, $job['id']], $params)
                    );

                    $reserved = $database->read($this->options['table'], $job['id']);

                    if (!is_null($reserved) && $reserved['reservation'] === $token) {
                        return $reserved;
                    }

                    // another worker took it first, the next one is tried. Inside a transaction the same
                    // job can be read again (MySQL repeatable read), so it stops
                    if ($database->inTransaction()) {
                        return null;
                    }
                }
            }

            /**
             * Run the handler of a reserved job, then delete, release or fail it.
             */
            private function process(array $row)
            {
                $database = $this->service('database');
                $job = [
                    'id' => $row['id'],
                    'queue' => $row['queue_name'],
                    'name' => $row['job_name'],
                    'attempts' => (int) $row['attempts'],
                ];

                $missing = !isset($this->handlers[$row['job_name']]);
                $payload = (array) json_decode($row['payload'], true);

                $this->emit('queue:processing', ['job' => $job, 'payload' => $payload]);

                try {
                    if ($missing) {
                        throw new LogicException(sprintf('The job "%s" has no handler, register it with queue->handle().', $row['job_name']));
                    }

                    call_user_func($this->handlers[$row['job_name']], $payload, $job);
                } catch (Throwable $exception) {
                    $final = $job['attempts'] >= $this->tries($row['job_name']) || $missing;
                    $error = get_class($exception).': '.$exception->getMessage();

                    if ($final) {
                        $database->query(
                            sprintf('UPDATE %s SET failed_at = ?, error = ?, reserved_at = NULL, reservation = NULL WHERE id = ? AND reservation = ?', $this->table()),
                            [time(), $error, $row['id'], $row['reservation']]
                        );
                    } else {
                        $database->query(
                            sprintf('UPDATE %s SET available_at = ?, error = ?, reserved_at = NULL, reservation = NULL WHERE id = ? AND reservation = ?', $this->table()),
                            [time() + $this->backoff($row['job_name'], $job['attempts']), $error, $row['id'], $row['reservation']]
                        );
                    }

                    $this->emit('queue:failed', ['job' => $job, 'payload' => $payload, 'exception' => $exception, 'final' => $final]);

                    $errors = $this->deps['errors'] ?? null;

                    if (is_object($errors) && method_exists($errors, 'report')) {
                        $errors->report($exception);
                    }

                    return;
                }

                // only the worker holding the reservation deletes the job: after `retry_after` another one may have taken it
                $database->query(
                    sprintf('DELETE FROM %s WHERE id = ? AND reservation = ?', $this->table()),
                    [$row['id'], $row['reservation']]
                );

                $this->emit('queue:processed', ['job' => $job, 'payload' => $payload]);
            }

            /**
             * Attempts before a job is failed.
             */
            private function tries(string $job): int
            {
                return (int) ($this->handlerOptions[$job]['tries'] ?? $this->options['tries']);
            }

            /**
             * Seconds to wait after the given attempt of a job.
             */
            private function backoff(string $job, int $attempts): int
            {
                $backoff = $this->handlerOptions[$job]['backoff'] ?? $this->options['backoff'];

                if (is_array($backoff)) {
                    $backoff = array_values($backoff);

                    return empty($backoff) ? 0 : (int) $backoff[min($attempts, count($backoff)) - 1];
                }

                return (int) $backoff * $attempts;
            }

            /**
             * @throws InvalidArgumentException When the payload can't be encoded
             */
            private function encode(array $payload): string
            {
                $encoded = json_encode($payload);

                if (false === $encoded) {
                    throw new InvalidArgumentException('The payload of the job can\'t be encoded as JSON: '.json_last_error_msg().'.');
                }

                return $encoded;
            }

            private function insert(string $id, string $job, string $payload, int $delay, string $queue): string
            {
                $now = time();

                $this->service('database')->create($this->options['table'], [
                    'id' => $id,
                    'queue_name' => $queue,
                    'job_name' => $job,
                    'payload' => $payload,
                    'attempts' => 0,
                    'available_at' => $now + max(0, $delay),
                    'created_at' => $now,
                ]);

                $this->emit('queue:pushed', ['id' => $id, 'job' => $job, 'queue' => $queue, 'payload' => (array) json_decode($payload, true)]);

                return $id;
            }

            /**
             * Quoted name of the table.
             */
            private function table(): string
            {
                return $this->service('database')->quoteIdentifier($this->options['table']);
            }

            /**
             * Run an operation on the table without creating it first: it's created (and the operation repeated)
             * only when the operation fails, so the requests that add jobs don't run a `CREATE TABLE` each.
             * Inside a transaction a failure can't be recovered (PostgreSQL), so the table is created before.
             *
             * @return mixed
             */
            private function ensured(callable $operation)
            {
                if (!$this->ready && $this->service('database')->inTransaction()) {
                    $this->prepare();
                }

                if ($this->ready) {
                    return $operation();
                }

                try {
                    return $operation();
                } catch (PDOException $exception) {
                    $this->prepare();

                    return $operation();
                }
            }

            /**
             * Create the table when it doesn't exist.
             */
            private function prepare()
            {
                if ($this->ready) {
                    return;
                }

                $database = $this->service('database');

                $database->query(
                    sprintf(
                        'CREATE TABLE IF NOT EXISTS %s ('
                        .'id VARCHAR(40) NOT NULL PRIMARY KEY,'
                        .'queue_name VARCHAR(64) NOT NULL,'
                        .'job_name VARCHAR(190) NOT NULL,'
                        // TEXT is limited to 64KB in MySQL
                        .'payload %s NOT NULL,'
                        .'attempts INT NOT NULL DEFAULT 0,'
                        .'available_at INT NOT NULL,'
                        .'reserved_at INT DEFAULT NULL,'
                        .'reservation VARCHAR(32) DEFAULT NULL,'
                        .'failed_at INT DEFAULT NULL,'
                        .'error TEXT DEFAULT NULL,'
                        .'created_at INT NOT NULL'
                        .')',
                        $this->table(),
                        'mysql' === $database->driver() ? 'LONGTEXT' : 'TEXT'
                    )
                );

                // the workers look for the next job by queue and availability
                $index = sprintf('CREATE INDEX %s ON %s (queue_name, failed_at, available_at)', $database->quoteIdentifier(str_replace('.', '_', $this->options['table']).'_next'), $this->table());

                try {
                    // MySQL has no IF NOT EXISTS for the indexes
                    $database->query('mysql' === $database->driver() ? $index : str_replace('CREATE INDEX', 'CREATE INDEX IF NOT EXISTS', $index));
                } catch (PDOException $exception) {
                    // already created
                }

                $this->ready = true;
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

            /**
             * Dispatch an event of the service, when the listener service can do it.
             */
            private function emit(string $name, array $data = [])
            {
                $listener = $this->deps['listener'] ?? null;

                if (is_object($listener) && method_exists($listener, 'emit')) {
                    $listener->emit($name, $data);
                }
            }
        };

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

                return !json_validate($this->body());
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

                    if (0 !== strncmp($address, $network, $bytes)) {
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

                    $output = fopen('php://output', 'wb');

                    stream_copy_to_stream($handle, $output, $this->part[1] - $this->part[0] + 1, $this->part[0]);
                    fclose($output);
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

        /**
         * Named routes, URL generation and groups of routes.
         *
         * URLs can be generated only for routes made of literal characters,
         * escaped characters and named subpatterns, like `/posts/(?P<id>[0-9]+)`.
         */
        $deps['router'] = new class ($deps, $this) {
            /**
             * Dynamic set of dependencies, used to retrieve the middleware service.
             *
             * @var array
             */
            private $deps;

            /**
             * The framework instance, used to define routes.
             *
             * @var callable
             */
            private $mf;

            /**
             * Named routes, name => regular expression.
             *
             * @var string[]
             */
            private $routes = [];

            /**
             * Whether only the first route matching a request is invoked.
             *
             * @var bool
             */
            private $firstMatch = false;

            /**
             * Whether the routes of GET requests answer HEAD requests too.
             *
             * @var bool
             */
            private $matchHead = false;

            /**
             * @param array    $deps Dynamic set of dependencies.
             * @param callable $mf   The framework instance.
             */
            public function __construct(array &$deps, callable $mf)
            {
                $this->deps = &$deps;
                $this->mf = $mf;
            }

            /**
             * Invoke only the first route matching the request (by priority, then
             * in the order they're defined), instead of every matching route.
             */
            public function firstMatch(bool $enabled = true)
            {
                $this->firstMatch = $enabled;
            }

            public function isFirstMatch(): bool
            {
                return $this->firstMatch;
            }

            /**
             * Answer HEAD requests with the routes of GET requests, PHP doesn't send the body.
             */
            public function matchHead(bool $enabled = true)
            {
                $this->matchHead = $enabled;
            }

            public function isMatchingHead(): bool
            {
                return $this->matchHead;
            }

            /**
             * Define a named route, arguments are the same of the framework instance.
             */
            public function route(string $name, string $regex, callable $callback, string $method = 'GET', $priority = 0)
            {
                $this->name($name, $regex);

                return call_user_func($this->mf, $regex, $callback, $method, $priority);
            }

            /**
             * Give a name to a route regular expression.
             *
             * @throws InvalidArgumentException If the name is already used
             */
            public function name(string $name, string $regex)
            {
                if (isset($this->routes[$name])) {
                    throw new InvalidArgumentException(sprintf('Route "%s" already defined.', $name));
                }

                $this->routes[$name] = $this->compile($regex);
            }

            public function has(string $name): bool
            {
                return isset($this->routes[$name]);
            }

            /**
             * Compile the placeholders of a route to named subpatterns: `{id}` matches
             * a segment of the path (`[^/]+`), `{id:[0-9]+}` uses its own pattern.
             *
             * Quantifiers (like `{2}` or `{1,3}`) and escaped braces aren't placeholders.
             */
            public function compile(string $regex): string
            {
                if (!str_contains($regex, '{')) {
                    return $regex;
                }

                $compiled = '';
                $length = strlen($regex);

                for ($i = 0; $i < $length; ++$i) {
                    $char = $regex[$i];

                    if ('\\' === $char) {
                        $compiled .= substr($regex, $i, 2);
                        ++$i;

                        continue;
                    }

                    if ('{' !== $char || !preg_match('#\G\{([a-zA-Z_][a-zA-Z0-9_]*)([:}])#', $regex, $matches, 0, $i)) {
                        $compiled .= $char;

                        continue;
                    }

                    if ('}' === $matches[2]) {
                        $compiled .= '(?P<'.$matches[1].'>[^/]+)';
                        $i += strlen($matches[0]) - 1;

                        continue;
                    }

                    // the pattern ends at the brace closing the placeholder
                    $start = $i + strlen($matches[0]);
                    $depth = 1;

                    for ($end = $start; $end < $length; ++$end) {
                        if ('\\' === $regex[$end]) {
                            ++$end;
                        } elseif ('{' === $regex[$end]) {
                            ++$depth;
                        } elseif ('}' === $regex[$end] && 0 === --$depth) {
                            break;
                        }
                    }

                    // not closed, it's left unchanged
                    if ($depth > 0) {
                        $compiled .= $char;

                        continue;
                    }

                    $compiled .= '(?P<'.$matches[1].'>'.substr($regex, $start, $end - $start).')';
                    $i = $end;
                }

                return $compiled;
            }

            /**
             * Generate the URL of a named route.
             *
             * Values are URL encoded and must match their subpattern,
             * parameters not used by the route are added to the query string.
             *
             * @throws InvalidArgumentException If the route isn't defined, a parameter is missing or invalid
             * @throws LogicException           If the route can't be reversed
             */
            public function url(string $name, array $params = []): string
            {
                if (!isset($this->routes[$name])) {
                    throw new InvalidArgumentException(sprintf('Route "%s" not defined.', $name));
                }

                $path = '';

                foreach ($this->parse($name, $this->routes[$name]) as $part) {
                    if (is_string($part)) {
                        $path .= $part;

                        continue;
                    }

                    list($param, $pattern) = $part;

                    if (!array_key_exists($param, $params)) {
                        throw new InvalidArgumentException(sprintf('Missing parameter "%s" for route "%s".', $param, $name));
                    }

                    // the router matches the URL encoded path
                    $value = rawurlencode((string) $params[$param]);
                    unset($params[$param]);

                    if (!preg_match('#^(?:'.$pattern.')$#', $value)) {
                        throw new InvalidArgumentException(sprintf(
                            'Parameter "%s" of route "%s" must match "%s", "%s" given.',
                            $param,
                            $name,
                            $pattern,
                            $value
                        ));
                    }

                    $path .= $value;
                }

                $base = empty($_SERVER['REQUEST_URI']) ? '' : rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
                $query = empty($params) ? '' : '?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986);

                return $base.$path.$query;
            }

            /**
             * Define a group of routes, sharing a prefix of the path, a prefix
             * of the names and middlewares (the first one is the outermost).
             *
             * The callback receives an object with the same methods of the framework
             * instance for routes (with the name as fifth argument), `get`, `post`,
             * `put`, `patch`, `delete`, `route` and `group`.
             *
             * @param string     $prefix      Prefix of the regular expressions
             * @param callable   $define      Callback defining the routes
             * @param callable[] $middlewares Middlewares of the routes
             * @param string     $name        Prefix of the names
             */
            public function group(string $prefix, callable $define, array $middlewares = [], string $name = '')
            {
                $define(new class ($this, $this->deps, $prefix, $middlewares, $name) {
                    private $router;
                    private $deps;
                    private $prefix;
                    private $middlewares;
                    private $name;

                    public function __construct($router, array &$deps, string $prefix, array $middlewares, string $name)
                    {
                        $this->router = $router;
                        $this->deps = &$deps;
                        $this->prefix = $prefix;
                        $this->middlewares = $middlewares;
                        $this->name = $name;
                    }

                    public function __invoke(string $regex, callable $callback, string $method = 'GET', $priority = 0, $name = null)
                    {
                        assert(is_null($name) || is_string($name));

                        if (!empty($this->middlewares)) {
                            $middleware = $this->deps['middleware'];
                            $middleware = is_callable($middleware) ? call_user_func($middleware) : $middleware;
                            $callback = $middleware->wrap($callback, ...$this->middlewares);
                        }

                        if (is_null($name)) {
                            return call_user_func($this->router->instance(), $this->prefix.$regex, $callback, $method, $priority);
                        }

                        return $this->router->route($this->name.$name, $this->prefix.$regex, $callback, $method, $priority);
                    }

                    public function route(string $name, string $regex, callable $callback, string $method = 'GET', $priority = 0)
                    {
                        return $this($regex, $callback, $method, $priority, $name);
                    }

                    public function get(string $regex, callable $callback, $priority = 0, $name = null)
                    {
                        return $this($regex, $callback, 'GET', $priority, $name);
                    }

                    public function post(string $regex, callable $callback, $priority = 0, $name = null)
                    {
                        return $this($regex, $callback, 'POST', $priority, $name);
                    }

                    public function put(string $regex, callable $callback, $priority = 0, $name = null)
                    {
                        return $this($regex, $callback, 'PUT', $priority, $name);
                    }

                    public function patch(string $regex, callable $callback, $priority = 0, $name = null)
                    {
                        return $this($regex, $callback, 'PATCH', $priority, $name);
                    }

                    public function delete(string $regex, callable $callback, $priority = 0, $name = null)
                    {
                        return $this($regex, $callback, 'DELETE', $priority, $name);
                    }

                    /**
                     * Nested group, prefixes are concatenated and the outer middlewares are the outermost.
                     */
                    public function group(string $prefix, callable $define, array $middlewares = [], string $name = '')
                    {
                        $this->router->group(
                            $this->prefix.$prefix,
                            $define,
                            array_merge($this->middlewares, $middlewares),
                            $this->name.$name
                        );
                    }
                });
            }

            /**
             * The framework instance, used by groups to define routes.
             *
             * @return callable
             */
            public function instance()
            {
                return $this->mf;
            }

            /**
             * Methods listed by route methods, only simple lists like `GET|POST` can be listed.
             *
             * @param string[] $methods Methods (regular expressions) of the routes
             *
             * @return string[]
             */
            public function allowedMethods(array $methods): array
            {
                $allowed = [];

                foreach ($methods as $method) {
                    if (preg_match('#^[A-Za-z]+(\|[A-Za-z]+)*$#', $method)) {
                        $allowed = array_merge($allowed, explode('|', strtoupper($method)));
                    }
                }

                return array_values(array_unique($allowed));
            }

            /**
             * Response of an OPTIONS request matching only the path of routes, sent when CORS is enabled.
             *
             * @param string[] $methods Methods (regular expressions) of the routes matching the path
             *
             * @return object
             */
            public function options(array $methods)
            {
                $service = $this->deps['response'];
                $response = is_callable($service) ? call_user_func($service) : $service;
                $allowed = $this->allowedMethods($methods);

                $response->setStatus(204);

                if (!empty($allowed)) {
                    $response->setHeader('Allow', implode(', ', array_unique(array_merge($allowed, ['OPTIONS']))));
                }

                return $response;
            }

            /**
             * Split a route in literal parts and [name, subpattern] parameters.
             *
             * @throws LogicException If the route contains other regular expression constructs
             */
            private function parse(string $name, string $regex): array
            {
                $parts = [];
                $literal = '';
                $length = strlen($regex);
                $fail = function ($reason) use ($name, $regex) {
                    return new LogicException(sprintf('The URL of route "%s" (%s) can\'t be generated: %s.', $name, $regex, $reason));
                };

                for ($i = 0; $i < $length; ++$i) {
                    $char = $regex[$i];

                    if ('\\' === $char) {
                        $next = $regex[$i + 1] ?? '';

                        // \d, \w, \s, ... are character classes
                        if ('' === $next || ctype_alnum($next)) {
                            throw $fail('character classes are allowed only in named subpatterns');
                        }

                        $literal .= $next;
                        ++$i;

                        continue;
                    }

                    if ('(' === $char) {
                        if (!preg_match('#\G\(\?P?(?:<([a-zA-Z_][a-zA-Z0-9_]*)>|\'([a-zA-Z_][a-zA-Z0-9_]*)\')#', $regex, $matches, 0, $i)) {
                            throw $fail('only named subpatterns are allowed');
                        }

                        $end = $this->closingParenthesis($regex, $i);

                        if (is_null($end)) {
                            throw $fail('unbalanced parentheses');
                        }

                        if (isset($regex[$end + 1]) && str_contains('?*+{', $regex[$end + 1])) {
                            throw $fail('quantifiers aren\'t allowed after named subpatterns');
                        }

                        if ('' !== $literal) {
                            $parts[] = $literal;
                            $literal = '';
                        }

                        $start = $i + strlen($matches[0]);
                        $parts[] = ['' !== $matches[1] ? $matches[1] : $matches[2], substr($regex, $start, $end - $start)];
                        $i = $end;

                        continue;
                    }

                    if (str_contains('.[]()|*+?{}^$', $char)) {
                        throw $fail(sprintf('"%s" isn\'t allowed outside named subpatterns', $char));
                    }

                    $literal .= $char;
                }

                if ('' !== $literal) {
                    $parts[] = $literal;
                }

                return $parts;
            }

            /**
             * Position of the parenthesis closing the one at `$start`,
             * escaped characters and character classes are skipped.
             *
             * @return int|null
             */
            private function closingParenthesis(string $regex, int $start)
            {
                $depth = 0;
                $class = false;
                $length = strlen($regex);

                for ($i = $start; $i < $length; ++$i) {
                    $char = $regex[$i];

                    if ('\\' === $char) {
                        ++$i;
                    } elseif ($class) {
                        $class = ']' !== $char;
                    } elseif ('[' === $char) {
                        $class = true;

                        // a "]" right after "[" or "[^" is a literal character
                        if (']' === ($regex[$i + 1] ?? '')) {
                            ++$i;
                        } elseif ('^' === ($regex[$i + 1] ?? '') && ']' === ($regex[$i + 2] ?? '')) {
                            $i += 2;
                        }
                    } elseif ('(' === $char) {
                        ++$depth;
                    } elseif (')' === $char && 0 === --$depth) {
                        return $i;
                    }
                }

                return null;
            }
        };

        /**
         * Recurring tasks, run by a command line script that cron starts every minute.
         *
         * Tasks are registered with a cron expression of five fields (minute, hour,
         * day of the month, month, day of the week), each one a `*`, a number, a
         * range (`1-5`), a list (`1,15`) or a step (`*` + `/10`, `0-30/10`), or one of
         * the aliases `@hourly`, `@daily`, `@weekly`, `@monthly` and `@yearly`.
         * Times are in the default timezone of PHP, see `date_default_timezone_set()`.
         *
         * @link https://en.wikipedia.org/wiki/Cron#Overview
         */
        $deps['scheduler'] = new class ($deps) {
            /**
             * Dynamic set of dependencies, used to report the exceptions of the tasks.
             *
             * @var array
             */
            private $deps;

            /**
             * Tasks, name => ['callback' => callable, 'expression' => string].
             *
             * @var array
             */
            private $tasks = [];

            /**
             * Expressions of the aliases.
             *
             * @var string[]
             */
            private $aliases = [
                '@hourly' => '0 * * * *',
                '@daily' => '0 0 * * *',
                '@weekly' => '0 0 * * 0',
                '@monthly' => '0 0 1 * *',
                '@yearly' => '0 0 1 1 *',
            ];

            /**
             * @param array $deps Dynamic set of dependencies.
             */
            public function __construct(array &$deps = [])
            {
                $this->deps = &$deps;
            }

            /**
             * Register a task.
             *
             * @param string   $name       Unique name of the task
             * @param string   $expression Cron expression or alias
             * @param callable $callback   Function invoked when the task is due
             * @param int      $lock       Seconds a running task keeps its lock in the cache: a run of the same task starting
             *                             before it ends is skipped (0, the default, doesn't lock). The cache driver must be
             *                             shared by the processes and the lock must outlast the task, or it's released too early.
             *
             * @throws InvalidArgumentException When the name is already registered or the expression isn't valid
             */
            public function add(string $name, string $expression, callable $callback, int $lock = 0)
            {
                if (isset($this->tasks[$name])) {
                    throw new InvalidArgumentException(sprintf('Task "%s" already registered.', $name));
                }

                $expression = $this->aliases[$expression] ?? $expression;

                // the expression is checked now, not when the task is due
                $this->matches($expression, 0);

                $this->tasks[$name] = ['callback' => $callback, 'expression' => $expression, 'lock' => max(0, $lock)];
            }

            /**
             * Names of the tasks due in the minute of a time.
             *
             * @param int|null $time Timestamp, now by default
             *
             * @return string[]
             */
            public function due($time = null): array
            {
                $time = is_null($time) ? time() : (int) $time;

                return array_keys(array_filter($this->tasks, function ($task) use ($time) {
                    return $this->matches($task['expression'], $time);
                }));
            }

            /**
             * Run the tasks due in the minute of a time, an exception doesn't stop the other tasks:
             * it's reported by the errors service, when enabled, and returned.
             *
             * @param int|null $time Timestamp, now by default
             *
             * @return array Name of every task run => null, or the exception it threw
             */
            public function run($time = null): array
            {
                $results = [];

                foreach ($this->due($time) as $name) {
                    $lock = $this->tasks[$name]['lock'];
                    $cache = $lock > 0 ? $this->cache() : null;
                    $key = 'crystal_scheduler.'.sha1($name);

                    // still running: not in the results
                    if (!is_null($cache) && $this->busy($cache, $key, $lock)) {
                        continue;
                    }

                    try {
                        call_user_func($this->tasks[$name]['callback']);

                        $results[$name] = null;

                        $this->emit('scheduler:ran', ['task' => $name]);
                    } catch (Throwable $exception) {
                        $results[$name] = $exception;

                        $this->emit('scheduler:failed', ['task' => $name, 'exception' => $exception]);
                        $errors = $this->deps['errors'] ?? null;

                        if (is_object($errors) && method_exists($errors, 'report')) {
                            $errors->report($exception);
                        }
                    } finally {
                        if (!is_null($cache)) {
                            $cache->delete($key);
                        }
                    }
                }

                return $results;
            }

            /**
             * Take the lock of a task: true when another process holds it (the task is skipped), false when it's taken.
             *
             * With a driver counting without losing counts the first process to increment wins, so two crons
             * starting together can't both take it; the others check and set, with a short window between the two.
             */
            private function busy($cache, string $key, int $lock): bool
            {
                if (is_object($cache) && method_exists($cache, 'canIncrement') && $cache->canIncrement()) {
                    return 1 !== $cache->increment($key, $lock);
                }

                if ($cache->has($key)) {
                    return true;
                }

                $cache->set($key, true, $lock);

                return false;
            }

            /**
             * The cache service, it can be replaced at runtime.
             *
             * @return object
             */
            private function cache()
            {
                $cache = $this->deps['cache'];

                return is_callable($cache) ? call_user_func($cache) : $cache;
            }

            /**
             * Whether a cron expression matches the minute of a time.
             *
             * @throws InvalidArgumentException When the expression isn't valid
             */
            private function matches(string $expression, int $time): bool
            {
                $fields = preg_split('/\s+/', trim($expression));

                if (5 !== count($fields)) {
                    throw new InvalidArgumentException(sprintf('The cron expression "%s" must have 5 fields.', $expression));
                }

                list($minute, $hour, $day, $month, $weekday) = array_map('intval', explode(' ', date('i G j n w', $time)));

                $minutes = $this->field($fields[0], 0, 59, $minute);
                $hours = $this->field($fields[1], 0, 23, $hour);
                $days = $this->field($fields[2], 1, 31, $day);
                $months = $this->field($fields[3], 1, 12, $month);
                // 7 is Sunday too
                $weekdays = $this->field($fields[4], 0, 7, $weekday) || (0 === $weekday && $this->field($fields[4], 0, 7, 7));

                // when both days fields are restricted, one of them is enough, like cron does
                $either = '*' !== $fields[2][0] && '*' !== $fields[4][0];

                return $minutes && $hours && $months && ($either ? $days || $weekdays : $days && $weekdays);
            }

            /**
             * Whether a value matches a field of a cron expression.
             *
             * @throws InvalidArgumentException When the field isn't valid
             */
            private function field(string $field, int $min, int $max, int $value): bool
            {
                $matched = false;

                foreach (explode(',', $field) as $part) {
                    if (!preg_match('#^(?:(\*)|(\d+)(?:-(\d+))?)(?:/(\d+))?$#', $part, $match)) {
                        throw new InvalidArgumentException(sprintf('The cron field "%s" isn\'t valid.', $field));
                    }

                    $step = (int) ($match[4] ?? 1);

                    if ('*' === $match[1]) {
                        $from = $min;
                        $to = $max;
                    } else {
                        $from = (int) $match[2];
                        // "5/10" starts from 5, a single number without a step is just that number
                        $to = '' !== ($match[3] ?? '') ? (int) $match[3] : (isset($match[4]) ? $max : $from);
                    }

                    if ($step < 1 || $from < $min || $to > $max || $from > $to) {
                        throw new InvalidArgumentException(sprintf('The cron field "%s" isn\'t valid.', $field));
                    }

                    if ($value >= $from && $value <= $to && 0 === ($value - $from) % $step) {
                        $matched = true;
                    }
                }

                return $matched;
            }

            /**
             * Dispatch an event of the service, when the listener service can do it.
             */
            private function emit(string $name, array $data = [])
            {
                $listener = $this->deps['listener'] ?? null;

                if (is_object($listener) && method_exists($listener, 'emit')) {
                    $listener->emit($name, $data);
                }
            }
        };

        /**
         * Native sessions, started only when needed with hardened cookies.
         *
         * From the command line sessions aren't used: values are kept in memory
         * for the current execution.
         *
         * @link https://www.php.net/manual/en/book.session.php
         */
        $deps['session'] = new class () {
            /**
             * Values used when sessions aren't available.
             *
             * @var array
             */
            private $memory = [];

            /**
             * Whether the flash values of the previous request have been aged.
             *
             * @var bool
             */
            private $aged = false;

            /**
             * Start the session if needed.
             *
             * Cookies are `httponly`, `samesite=Lax` (unless configured differently)
             * and `secure` on HTTPS.
             */
            public function start(): bool
            {
                if (!$this->open()) {
                    return false;
                }

                // flash values of the previous request are kept for this one only,
                // sessions without flash values aren't changed
                if (!$this->aged) {
                    $this->aged = true;

                    if (isset($_SESSION['crystal_flash'])) {
                        $flash = ['old' => $_SESSION['crystal_flash']['new'] ?? [], 'new' => []];

                        if (empty($flash['old'])) {
                            unset($_SESSION['crystal_flash']);
                        } else {
                            $_SESSION['crystal_flash'] = $flash;
                        }
                    }
                }

                return true;
            }

            /**
             * Start the native session with hardened cookies.
             */
            private function open(): bool
            {
                if (PHP_SESSION_ACTIVE === session_status()) {
                    return true;
                }

                if (empty($_SERVER['REQUEST_URI']) || PHP_SESSION_DISABLED === session_status() || headers_sent()) {
                    return false;
                }

                if (!ini_get('session.use_cookies')) {
                    return session_start();
                }

                $params = session_get_cookie_params();
                $secure = $params['secure'] || (!empty($_SERVER['HTTPS']) && 'off' !== strtolower($_SERVER['HTTPS']));

                if (PHP_VERSION_ID >= 70300) {
                    session_set_cookie_params([
                        'lifetime' => $params['lifetime'],
                        'path' => $params['path'],
                        'domain' => $params['domain'],
                        'secure' => $secure,
                        'httponly' => true,
                        'samesite' => empty($params['samesite']) ? 'Lax' : $params['samesite'],
                    ]);
                } else {
                    session_set_cookie_params($params['lifetime'], $params['path'], $params['domain'], $secure, true);
                }

                return session_start();
            }

            /**
             * Whether the session would be new and empty: it's not active and the
             * request has no session cookie, so reading it doesn't need to start it.
             */
            private function isNew(): bool
            {
                return PHP_SESSION_ACTIVE !== session_status()
                    && empty($this->memory)
                    && !empty($_SERVER['REQUEST_URI'])
                    && ini_get('session.use_cookies')
                    && ini_get('session.use_only_cookies')
                    && !isset($_COOKIE[session_name()]);
            }

            /**
             * Change the session identifier keeping its values, it prevents session fixation.
             */
            public function regenerate(): bool
            {
                return $this->start() && session_regenerate_id(true);
            }

            public function get(string $key, $default = null)
            {
                if ($this->isNew()) {
                    return $default;
                }

                if (!$this->start()) {
                    return $this->memory[$key] ?? $default;
                }

                return $_SESSION[$key] ?? $default;
            }

            public function set(string $key, $value)
            {
                if (!$this->start()) {
                    $this->memory[$key] = $value;

                    return;
                }

                $_SESSION[$key] = $value;
            }

            public function has(string $key): bool
            {
                return !is_null($this->get($key));
            }

            public function remove(string $key)
            {
                if ($this->isNew()) {
                    return;
                }

                if (!$this->start()) {
                    unset($this->memory[$key]);

                    return;
                }

                unset($_SESSION[$key]);
            }

            /**
             * Read a value and remove it.
             */
            public function pull(string $key, $default = null)
            {
                $value = $this->get($key, $default);
                $this->remove($key);

                return $value;
            }

            /**
             * Store a value for the current and the next request, like a message
             * shown after a redirect.
             */
            public function flash(string $key, $value)
            {
                $flash = $this->get('crystal_flash', []);
                $flash['new'][$key] = $value;

                $this->set('crystal_flash', $flash);
            }

            /**
             * Read a value stored with `flash()` by this request or by the previous one.
             */
            public function getFlash(string $key, $default = null)
            {
                $flash = $this->get('crystal_flash', []);

                return $flash['new'][$key] ?? $flash['old'][$key] ?? $default;
            }

            /**
             * Store the values of a form for the next request, so the form can be
             * shown again with them. Fields containing "password" aren't stored.
             *
             * @param array    $input  Values of the form, by field name
             * @param string[] $except Other fields not to store, like `card_number` or `token`
             */
            public function flashInput(array $input, array $except = [])
            {
                $this->flash('crystal:input', array_filter($input, function ($field) use ($except) {
                    return false === stripos((string) $field, 'password') && !in_array($field, $except, true);
                }, ARRAY_FILTER_USE_KEY));
            }

            /**
             * Value of a form field stored with `flashInput()`.
             */
            public function old(string $field, $default = null)
            {
                return $this->getFlash('crystal:input', [])[$field] ?? $default;
            }
        };

        /**
         * Route callbacks for the files that describe a website to the machines: the health
         * check of the monitoring tools, `/.well-known/security.txt` (RFC 9116), `robots.txt`
         * (RFC 9309) and the XML sitemap (sitemaps.org).
         *
         * Each method returns a route callback:
         *
         *     $mf->get('/health', $mf('site')->health(['database' => function () { return true; }]));
         *     $mf->get('/robots\.txt', $mf('site')->robots(['*' => ['disallow' => ['/admin']]]));
         */
        $deps['site'] = new class ($deps) {
            /**
             * Dynamic set of dependencies, used to retrieve the response service.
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
             * Health check of the application, for load balancers and monitoring tools: the response is
             * JSON (`application/health+json`, IETF draft "Health Check Response Format for HTTP APIs") with
             * the `status` `pass`, `warn` or `fail`, and 503 when it fails.
             *
             * Every check is a callback returning `true` (or nothing) when it passes, `false` when it fails
             * or the status as a string (`pass`, `warn`, `fail`). A check throwing an exception fails.
             *
             * Options:
             *
             *   details  bool  show the status of each check, and not only the total (default false: the names
             *                  of the services are information for who attacks them)
             *
             * @param callable[] $checks  Name => callback
             * @param array      $options See above
             *
             * @return callable
             */
            public function health(array $checks = [], array $options = [])
            {
                return function () use ($checks, $options) {
                    $order = ['pass' => 0, 'warn' => 1, 'fail' => 2];
                    $total = 'pass';
                    $details = [];

                    foreach ($checks as $name => $check) {
                        try {
                            $result = call_user_func($check);
                            $status = is_string($result) && isset($order[strtolower($result)]) ? strtolower($result) : (false === $result ? 'fail' : 'pass');
                        } catch (\Throwable $exception) {
                            $status = 'fail';
                        }

                        $details[$name] = [['status' => $status]];

                        if ($order[$status] > $order[$total]) {
                            $total = $status;
                        }
                    }

                    $body = ['status' => $total];

                    if (!empty($options['details']) && !empty($details)) {
                        $body['checks'] = $details;
                    }

                    return $this->service('response')
                        ->json($body, 'fail' === $total ? 503 : 200)
                        ->setHeader('Content-Type', 'application/health+json')
                        ->setHeader('Cache-Control', 'no-store');
                };
            }

            /**
             * The `security.txt` file, where the researchers who find a vulnerability learn how to report it (RFC 9116):
             * serve it at `/.well-known/security.txt`.
             *
             * Fields: `contact` (required, an address, `mailto:`, `tel:` or `https:` one, or a list), `expires` (required,
             * a date: the file shouldn't be trusted after it, renew it), `encryption`, `acknowledgments`, `preferred_languages`
             * (a list), `canonical`, `policy`, `hiring` and `csaf`.
             *
             * @param array $fields See above
             *
             * @return callable
             *
             * @throws InvalidArgumentException When `contact` or `expires` are missing or not valid, or a value has line breaks
             */
            public function securityTxt(array $fields)
            {
                if (empty($fields['contact']) || empty($fields['expires'])) {
                    throw new InvalidArgumentException('security.txt needs the "contact" and "expires" fields.');
                }

                $expires = $fields['expires'] instanceof \DateTimeInterface ? $fields['expires']->getTimestamp() : (is_int($fields['expires']) ? $fields['expires'] : strtotime((string) $fields['expires']));

                if (false === $expires) {
                    throw new InvalidArgumentException('The "expires" field of security.txt must be a date.');
                }

                $lines = [];
                $names = [
                    'contact' => 'Contact',
                    'expires' => 'Expires',
                    'encryption' => 'Encryption',
                    'acknowledgments' => 'Acknowledgments',
                    'preferred_languages' => 'Preferred-Languages',
                    'canonical' => 'Canonical',
                    'policy' => 'Policy',
                    'hiring' => 'Hiring',
                    'csaf' => 'CSAF',
                ];

                foreach ($names as $key => $name) {
                    if (empty($fields[$key])) {
                        continue;
                    }

                    $values = 'expires' === $key
                        ? [gmdate('Y-m-d\TH:i:s\Z', $expires)]
                        : ('preferred_languages' === $key ? [implode(', ', (array) $fields[$key])] : array_values((array) $fields[$key]));

                    foreach ($values as $value) {
                        $value = (string) $value;

                        if (preg_match('/[\r\n]/', $value)) {
                            throw new InvalidArgumentException('The fields of security.txt can\'t have line breaks.');
                        }

                        // a contact without a scheme is an email address
                        if ('contact' === $key && !preg_match('#^[a-z][a-z0-9+.-]*:#i', $value)) {
                            $value = 'mailto:'.$value;
                        }

                        $lines[] = $name.': '.$value;
                    }
                }

                return $this->text(implode("\n", $lines)."\n");
            }

            /**
             * The `robots.txt` file: what the crawlers can visit (RFC 9309).
             *
             * @param array    $groups   User agent => `['allow' => paths, 'disallow' => paths]`: `*` is every crawler,
             *                           an empty list of `disallow` allows everything
             * @param string[] $sitemaps Addresses of the sitemaps
             *
             * @return callable
             *
             * @throws InvalidArgumentException When a value has line breaks
             */
            public function robots(array $groups = ['*' => ['disallow' => []]], array $sitemaps = [])
            {
                $lines = [];

                foreach ($groups as $agent => $rules) {
                    $lines[] = 'User-agent: '.$agent;

                    foreach (['allow' => 'Allow', 'disallow' => 'Disallow'] as $key => $name) {
                        $paths = (array) ($rules[$key] ?? []);

                        // an empty "Disallow" is the only way to say that everything is allowed
                        if ('disallow' === $key && empty($paths) && !isset($rules['allow'])) {
                            $paths = [''];
                        }

                        foreach ($paths as $path) {
                            $lines[] = rtrim($name.': '.$path);
                        }
                    }

                    $lines[] = '';
                }

                foreach ($sitemaps as $sitemap) {
                    $lines[] = 'Sitemap: '.$sitemap;
                }

                foreach ($lines as $line) {
                    if (preg_match('/[\r\n]/', $line)) {
                        throw new InvalidArgumentException('The values of robots.txt can\'t have line breaks.');
                    }
                }

                return $this->text(rtrim(implode("\n", $lines))."\n");
            }

            /**
             * The XML sitemap, the list of the pages for the search engines (sitemaps.org).
             *
             * Every page is an address, or an array with `loc` and the optional `lastmod` (timestamp, date or
             * `DateTimeInterface`), `changefreq` (`always`, `hourly`, `daily`, `weekly`, `monthly`, `yearly`, `never`) and
             * `priority` (0 to 1). The pages can be a function returning them, so they're read from the database
             * only when the sitemap is requested.
             *
             * Options:
             *
             *   base  string  prefix of the relative addresses, like `https://example.com`
             *
             * A sitemap has up to 50,000 pages: use more files for more.
             *
             * @param array|callable $pages   Pages, or a function returning them
             * @param array          $options See above
             *
             * @return callable
             *
             * @throws InvalidArgumentException When a page isn't valid
             * @throws LengthException          When there are more than 50,000 pages
             */
            public function sitemap($pages, array $options = [])
            {
                return function () use ($pages, $options) {
                    $pages = !is_array($pages) && is_callable($pages) ? call_user_func($pages) : $pages;
                    $pages = is_array($pages) ? $pages : iterator_to_array($pages, false);

                    if (count($pages) > 50000) {
                        throw new LengthException('A sitemap has up to 50,000 pages.');
                    }

                    $escape = function ($value) {
                        return htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    };

                    $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

                    foreach ($pages as $page) {
                        $page = is_array($page) ? $page : ['loc' => $page];
                        $loc = (string) ($page['loc'] ?? '');

                        if (!preg_match('#^https?://#i', $loc)) {
                            if (empty($options['base'])) {
                                throw new InvalidArgumentException('The pages of a sitemap need an absolute address or the "base" option: '.$loc);
                            }

                            $loc = rtrim($options['base'], '/').'/'.ltrim($loc, '/');
                        }

                        $xml .= "  <url>\n    <loc>".$escape($loc)."</loc>\n";

                        if (isset($page['lastmod'])) {
                            $time = $page['lastmod'] instanceof \DateTimeInterface ? $page['lastmod']->getTimestamp() : (is_int($page['lastmod']) ? $page['lastmod'] : strtotime((string) $page['lastmod']));

                            if (false === $time) {
                                throw new InvalidArgumentException('Invalid lastmod of a sitemap page: '.$loc);
                            }

                            $xml .= '    <lastmod>'.gmdate('Y-m-d\TH:i:s\Z', $time)."</lastmod>\n";
                        }

                        if (isset($page['changefreq'])) {
                            if (!in_array($page['changefreq'], ['always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never'], true)) {
                                throw new InvalidArgumentException('Invalid changefreq of a sitemap page: '.$loc);
                            }

                            $xml .= '    <changefreq>'.$page['changefreq']."</changefreq>\n";
                        }

                        if (isset($page['priority'])) {
                            if (!is_numeric($page['priority']) || $page['priority'] < 0 || $page['priority'] > 1) {
                                throw new InvalidArgumentException('Invalid priority of a sitemap page: '.$loc);
                            }

                            $xml .= '    <priority>'.number_format((float) $page['priority'], 1, '.', '')."</priority>\n";
                        }

                        $xml .= "  </url>\n";
                    }

                    return $this->service('response')
                        ->setHeader('Content-Type', 'application/xml; charset=utf-8')
                        ->setBody($xml.'</urlset>'."\n");
                };
            }

            /**
             * Route callback sending a plain text file.
             *
             * @return callable
             */
            private function text(string $content)
            {
                return function () use ($content) {
                    return $this->service('response')
                        ->setHeader('Content-Type', 'text/plain; charset=utf-8')
                        ->setBody($content);
                };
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

        unset($deps['template:escape']);

        $deps['template'] = new class () {
            /**
             * Layout requested by the template currently rendered.
             *
             * @var array|null
             */
            private $layout;

            /**
             * Rendered sections, shared between a template and its layouts.
             *
             * @var array
             */
            private $sections = [];

            /**
             * Names of the sections opened and not closed yet.
             *
             * @var array
             */
            private $sectionsStack = [];

            /**
             * Nesting level of render calls, used to reset sections between renders.
             *
             * @var int
             */
            private $depth = 0;

            /**
             * Directory of the templates with a relative path, null to use the path as it is.
             *
             * @var string|null
             */
            private $directory;

            /**
             * Data available in every template.
             *
             * @var array
             */
            private $shared = [];

            /**
             * Find the templates with a relative path in a directory, the
             * `.html.php` extension can be omitted.
             */
            public function setDirectory(string $directory)
            {
                $this->directory = rtrim($directory, '/\\');
            }

            /**
             * Share data with every template, like the current user: values passed
             * to `render()` with the same name take precedence.
             *
             * @param array|string $key   Name of the value, or values by name
             * @param mixed        $value
             */
            public function share($key, $value = null)
            {
                $this->shared = is_array($key) ? array_replace($this->shared, $key) : array_replace($this->shared, [$key => $value]);
            }

            /**
             * Simple template engine to manipulate and render .php files.
             *
             * @return string
             */
            public function render(string $template, array $data = [])
            {
                $template = $this->find($template);
                $data += $this->shared;

                if (false === stream_resolve_include_path($template)) {
                    throw new InvalidArgumentException(sprintf('Template "%s" not found.', $template));
                }

                if (0 === $this->depth) {
                    $this->sections = [];
                }

                $obLevel = ob_get_level();
                $stackSize = count($this->sectionsStack);
                $previousLayout = $this->layout;
                $this->layout = null;
                ++$this->depth;

                try {
                    ob_start();

                    // the closure isolates the scope, $template and $data can't be overwritten
                    $load = function () {
                        extract(func_get_arg(1), EXTR_SKIP);

                        require func_get_arg(0);
                    };
                    $load($template, array_diff_key($data, ['this' => null]));

                    if (count($this->sectionsStack) > $stackSize) {
                        throw new LogicException(sprintf('Section "%s" not closed.', array_last($this->sectionsStack)));
                    }

                    $content = ob_get_clean();
                    $layout = $this->layout;

                    if (null !== $layout) {
                        $this->sections['content'] = $content;
                        $content = $this->render($layout[0], array_merge($data, $layout[1]));
                    }

                    return $content;
                } finally {
                    // buffers left open by a failure (or by unclosed sections) are discarded
                    while (ob_get_level() > $obLevel) {
                        ob_end_clean();
                    }

                    $this->sectionsStack = array_slice($this->sectionsStack, 0, $stackSize);
                    $this->layout = $previousLayout;
                    --$this->depth;

                    if (0 === $this->depth) {
                        $this->sections = [];
                    }
                }
            }

            /**
             * Wrap the current template into a layout, the output of the template
             * will be available in the layout as the "content" section.
             *
             * @param string $template
             * @param array  $data     additional data merged into the template data
             */
            public function layout(string $template, array $data = [])
            {
                $this->layout = [$template, $data];
            }

            /**
             * Start capturing the output of a section.
             *
             * @param string $name
             */
            public function start(string $name)
            {
                if ('content' === $name) {
                    throw new LogicException('Section name "content" is reserved.');
                }

                $this->sectionsStack[] = $name;

                ob_start();
            }

            /**
             * Stop capturing the output of the last section started.
             * Sections defined by a template have precedence over the ones defined
             * by its layouts, so layouts can define defaults.
             */
            public function stop()
            {
                if (empty($this->sectionsStack)) {
                    throw new LogicException('No section started.');
                }

                $name = array_pop($this->sectionsStack);
                $content = ob_get_clean();

                if (!isset($this->sections[$name])) {
                    $this->sections[$name] = $content;
                }
            }

            /**
             * Get the content of a section.
             *
             * @param string $name
             * @param string $default returned when the section isn't defined
             *
             * @return string
             */
            public function section(string $name, string $default = '')
            {
                return $this->sections[$name] ?? $default;
            }

            /**
             * Escape values to be rendered safely in templates.
             *
             * @param mixed $value
             *
             * @return string
             */
            public function e($value)
            {
                if (is_array($value) || (is_object($value) && !method_exists($value, '__toString'))) {
                    throw new InvalidArgumentException(sprintf('Value of type "%s" can\'t be escaped.', gettype($value)));
                }

                return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            }

            /**
             * Path of a template, found in the directory when it's set.
             */
            private function find(string $template): string
            {
                // absolute paths (Unix, Windows and stream wrappers) are used as they are
                if (is_null($this->directory) || preg_match('#^([/\\\\]|[a-zA-Z]:|[a-z][a-z0-9+.-]*://)#', $template)) {
                    return $template;
                }

                foreach ([$template, $template.'.html.php'] as $name) {
                    if (is_file($this->directory.'/'.$name)) {
                        return $this->directory.'/'.$name;
                    }
                }

                return $template;
            }
        };

        /**
         * Translations of the messages of the application, with placeholders and plurals.
         *
         * The messages of a language are an array (nested arrays become keys with dots) from a PHP file returning it
         * or a JSON file, found in a directory (`setDirectory()`, one file for each language, like `it.php`) or added
         * with `add()`. A language like `pt-BR` falls back to `pt`, then to the fallback language.
         *
         *     $translator = $mf('translator');
         *     $translator->setDirectory(__DIR__.'/lang');
         *     $translator->setLocale($request->language(['en', 'it']));
         *
         *     $translator->get('welcome', ['name' => 'Ada']); // "Welcome, Ada!" for "welcome" => "Welcome, :name!"
         *     $translator->choice('apples', 3);               // "3 apples" for "apples" => "{0} No apples|{1} One apple|[2,*] :count apples"
         */
        $deps['translator'] = new class () {
            /**
             * @var string
             */
            private $locale = 'en';

            /**
             * @var string
             */
            private $fallback = 'en';

            /**
             * @var string|null
             */
            private $directory;

            /**
             * Messages by locale, flattened.
             *
             * @var array[]
             */
            private $messages = [];

            /**
             * Locales whose files were already read.
             *
             * @var bool[]
             */
            private $loaded = [];

            /**
             * Rules of the plural forms, locale => callable returning the index of the form of a number.
             *
             * @var callable[]
             */
            private $rules = [];

            /**
             * Language of the messages, like `en` or `pt-BR`.
             */
            public function setLocale(string $locale)
            {
                $this->locale = $locale;
            }

            public function locale(): string
            {
                return $this->locale;
            }

            /**
             * Language of the messages that are missing in the current one.
             */
            public function setFallback(string $locale)
            {
                $this->fallback = $locale;
            }

            /**
             * Directory with a file for each language (`it.php` or `it.json`, `pt-BR.php`...): they're read when needed.
             */
            public function setDirectory(string $directory)
            {
                $this->directory = rtrim($directory, '/\\');
                $this->loaded = [];
            }

            /**
             * Add messages, merged with the ones of the language.
             *
             * @param array $messages Messages by key, nested arrays become keys with dots (`['auth' => ['failed' => '...']]` is `auth.failed`)
             */
            public function add(string $locale, array $messages)
            {
                $this->messages[$locale] = array_replace($this->messages[$locale] ?? [], $this->flatten($messages));
            }

            /**
             * Function returning the index of the plural form used by a number, for the languages with more forms
             * than "one" and "other" (the default: the first form for 1, the second for the other numbers).
             * It's used by the messages with the forms separated by `|` and no selectors, like `one apple|:count apples`.
             *
             *     $translator->setPluralRule('fr', function ($count) { return $count < 2 ? 0 : 1; });
             */
            public function setPluralRule(string $locale, callable $rule)
            {
                $this->rules[$locale] = $rule;
            }

            /**
             * Whether the message exists in the current language (or in its fallbacks).
             */
            public function has(string $key, $locale = null): bool
            {
                return !is_null($this->find($key, $locale));
            }

            /**
             * Translate a message, the key itself when it doesn't exist.
             *
             * @param array $replace Values of the placeholders: `:name` is replaced by `$replace['name']`,
             *                       `:Name` with the first letter in uppercase and `:NAME` in uppercase
             */
            public function get(string $key, array $replace = [], $locale = null): string
            {
                $message = $this->find($key, $locale);

                return $this->replace(is_null($message) ? $key : $message, $replace);
            }

            /**
             * Translate a message by a number, using `:count` as a placeholder. The forms are separated by `|`:
             *
             * - with selectors: `{0} none|{1} one|[2,5] a few|[6,*] many` (`{n}` an exact number, `[from,to]` a range, `*` no limit)
             * - without selectors: `one apple|:count apples`, see `setPluralRule()`
             *
             * @param int|float $count
             */
            public function choice(string $key, $count, array $replace = [], $locale = null): string
            {
                $locale = $locale ?? $this->locale;
                $message = $this->find($key, $locale);
                $message = is_null($message) ? $key : $message;
                $forms = explode('|', $message);

                $text = null;

                foreach ($forms as $form) {
                    if (preg_match('/^\s*(?:\{(-?[0-9.]+)\}|\[(-?[0-9.]+),\s*(-?[0-9.]+|\*)\])\s*(.*)$/s', $form, $match)) {
                        $exact = '' !== $match[1];

                        if (($exact && (float) $match[1] === (float) $count)
                            || (!$exact && $count >= (float) $match[2] && ('*' === $match[3] || $count <= (float) $match[3]))
                        ) {
                            $text = $match[4];

                            break;
                        }

                        continue;
                    }
                }

                if (is_null($text)) {
                    // the forms with selectors that don't match are ignored, the plain ones are chosen by the rule
                    $plain = array_values(array_filter($forms, function ($form) {
                        return !preg_match('/^\s*(?:\{-?[0-9.]+\}|\[-?[0-9.]+,\s*(?:-?[0-9.]+|\*)\])/', $form);
                    }));

                    if (empty($plain)) {
                        $plain = [$message];
                    }

                    $rule = $this->rules[$locale] ?? $this->rules[strtok($locale, '-')] ?? function ($count) {
                        return 1 == $count ? 0 : 1;
                    };

                    $text = trim($plain[min((int) call_user_func($rule, $count), count($plain) - 1)]);
                }

                return $this->replace($text, ['count' => $count] + $replace);
            }

            /**
             * Message in the first locale that has it, in order: `pt-BR`, `pt`, the fallback.
             *
             * @param string|null $locale
             *
             * @return string|null
             */
            private function find(string $key, $locale = null)
            {
                $locale = $locale ?? $this->locale;
                $candidates = [$locale];

                if (false !== strpos($locale, '-')) {
                    $candidates[] = strtok($locale, '-');
                }

                $candidates[] = $this->fallback;

                foreach (array_unique($candidates) as $candidate) {
                    $this->read($candidate);

                    if (isset($this->messages[$candidate][$key]) && is_string($this->messages[$candidate][$key])) {
                        return $this->messages[$candidate][$key];
                    }
                }

                return null;
            }

            /**
             * Read the file of a locale from the directory, once.
             */
            private function read(string $locale)
            {
                if (is_null($this->directory) || isset($this->loaded[$locale])) {
                    return;
                }

                $this->loaded[$locale] = true;

                // the name comes from the application or from a request: it must be a plain language tag
                if (!preg_match('/^[a-zA-Z0-9]+([_-][a-zA-Z0-9]+)*$/', $locale)) {
                    return;
                }

                $messages = [];

                if (is_file($file = $this->directory.'/'.$locale.'.php')) {
                    $messages = (function ($file) {
                        return include $file;
                    })($file);
                } elseif (is_file($file = $this->directory.'/'.$locale.'.json')) {
                    $messages = json_decode((string) file_get_contents($file), true);

                    if (!is_array($messages)) {
                        throw new UnexpectedValueException(sprintf('The translations file %s isn\'t valid JSON.', $file));
                    }
                }

                if (!is_array($messages)) {
                    throw new UnexpectedValueException(sprintf('The translations file %s must return an array.', $file));
                }

                // messages added with add() take precedence over the files
                $this->messages[$locale] = array_replace($this->flatten($messages), $this->messages[$locale] ?? []);
            }

            private function flatten(array $messages, string $prefix = ''): array
            {
                $flat = [];

                foreach ($messages as $key => $value) {
                    if (is_array($value)) {
                        $flat += $this->flatten($value, $prefix.$key.'.');
                    } else {
                        $flat[$prefix.$key] = $value;
                    }
                }

                return $flat;
            }

            private function replace(string $message, array $replace): string
            {
                if (empty($replace)) {
                    return $message;
                }

                $pairs = [];

                foreach ($replace as $name => $value) {
                    $value = (string) $value;
                    $pairs[':'.$name] = $value;
                    $pairs[':'.ucfirst($name)] = ucfirst($value);
                    $pairs[':'.strtoupper($name)] = strtoupper($value);
                }

                // the longest names first: `:name` doesn't replace the start of `:names`
                uksort($pairs, function ($a, $b) {
                    return strlen($b) - strlen($a);
                });

                return strtr($message, $pairs);
            }
        };

        /**
         * Uploaded files: they're checked and stored with a name chosen by the server.
         *
         * The name, the type and the size sent by the client can't be trusted, so
         * the size is the real one, the type is detected from the content (with the
         * `fileinfo` extension) and the stored name is random. The extension of the
         * stored file comes from the detected type, or from the name when the type
         * isn't known, executable extensions are always refused.
         *
         * Errors are exceptions with a `getStatusCode()` method (413, 415 or 422),
         * the errors service renders them as responses.
         *
         * @link https://www.php.net/manual/en/features.file-upload.php
         */
        $deps['upload'] = new class ($deps) {
            /**
             * Dynamic set of dependencies, used to retrieve the listener service.
             *
             * @var array
             */
            private $deps;

            public function __construct(array &$deps = [])
            {
                $this->deps = &$deps;
            }

            /**
             * Extensions of the most common types.
             *
             * @var string[]
             */
            private $extensions = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/gif' => 'gif',
                'image/webp' => 'webp',
                'application/pdf' => 'pdf',
                'text/plain' => 'txt',
                'text/csv' => 'csv',
                'application/json' => 'json',
                'application/zip' => 'zip',
            ];

            /**
             * Extensions of the files a server can execute, never accepted.
             *
             * @var string
             */
            private $executables = '/^(php\d*|phtml|phar|pht|phps|cgi|pl|py|rb|sh|bash|exe|bat|cmd|com|jsp|asp|aspx|htaccess)$/i';

            /**
             * Extensions of the files a browser runs when it opens them, refused with `block_active`.
             *
             * @var string
             */
            private $active = '/^(html?|xhtml|shtml|svgz?|xml|xsl|js|mjs)$/i';

            /**
             * Check an uploaded file.
             *
             * Options:
             * - max_size: maximum size in bytes, 2 MB by default
             * - types: allowed types detected from the content, like `image/png` or `image/*`, any by default
             * - extensions: allowed extensions of the name sent by the client, like `csv`, any by default
             * - block_active: refuse the files a browser runs when it opens them (HTML, SVG, XML, JavaScript), by
             *   extension and by type, `false` by default: use it when the directory is served by the website
             *
             * @param array|null $file    Item of `$_FILES`, like the one returned by `request->file()`
             * @param array      $options Options
             *
             * @throws InvalidArgumentException For unknown options
             *
             * @return string|null The reason why the file is refused, null when it's valid
             */
            public function check($file, array $options = [])
            {
                $problem = $this->inspect($file, $options);

                return is_null($problem) ? null : $problem[1];
            }

            /**
             * Check an uploaded file and move it to a directory, see `check()` for the options.
             *
             * @param array|null $file      Item of `$_FILES`, like the one returned by `request->file()`
             * @param string     $directory Directory of the file, created when it doesn't exist
             * @param array      $options   Options
             *
             * @throws InvalidArgumentException For unknown options
             * @throws RuntimeException         When the file is refused or can't be stored, with a `getStatusCode()` method
             *
             * @return array Stored file: `name` (random), `path`, `original` (name sent by the client), `type` and `size`
             */
            public function store($file, string $directory, array $options = []): array
            {
                $problem = $this->inspect($file, $options);

                if (!is_null($problem)) {
                    $this->fail($problem[0], $problem[1]);
                }

                $type = $this->type($file['tmp_name']);
                $extension = $this->extension($file, $type);
                $name = bin2hex(random_bytes(16)).('' === $extension ? '' : '.'.$extension);
                $directory = rtrim($directory, '/\\');

                if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
                    $this->fail(500, 'The upload directory can\'t be created.');
                }

                $path = $directory.DIRECTORY_SEPARATOR.$name;
                $size = (int) filesize($file['tmp_name']);

                // the command line has no uploads: scripts (and tests) hand over a plain file
                $moved = is_uploaded_file($file['tmp_name'])
                    ? move_uploaded_file($file['tmp_name'], $path)
                    : ('cli' === PHP_SAPI && @rename($file['tmp_name'], $path));

                if (!$moved) {
                    $this->fail(500, 'The uploaded file can\'t be stored.');
                }

                $stored = [
                    'name' => $name,
                    'path' => $path,
                    'original' => basename(str_replace('\\', '/', (string) $file['name'])),
                    'type' => $type,
                    'size' => $size,
                ];

                $this->emit('upload:stored', ['file' => $stored]);

                return $stored;
            }

            /**
             * Reason why a file is refused.
             *
             * @return array|null [status, message], null when the file is valid
             */
            private function inspect($file, array $options)
            {
                $unknown = array_diff_key($options, ['max_size' => 1, 'types' => 1, 'extensions' => 1, 'block_active' => 1]);

                if (!empty($unknown)) {
                    throw new InvalidArgumentException(sprintf('Unknown upload options: %s.', implode(', ', array_keys($unknown))));
                }

                $options += ['max_size' => 2097152, 'types' => [], 'extensions' => [], 'block_active' => false];

                if (!is_array($file) || !isset($file['error'], $file['tmp_name'], $file['name']) || is_array($file['error']) || !is_string($file['tmp_name'])) {
                    return [422, 'No file was uploaded.'];
                }

                switch ($file['error']) {
                    case UPLOAD_ERR_OK:
                        break;

                    case UPLOAD_ERR_NO_FILE:
                        return [422, 'No file was uploaded.'];

                    case UPLOAD_ERR_INI_SIZE:
                    case UPLOAD_ERR_FORM_SIZE:
                        return [413, 'The file is too large.'];

                    case UPLOAD_ERR_PARTIAL:
                        return [422, 'The file was only partially uploaded.'];

                    default:
                        return [500, 'The file can\'t be received by the server.'];
                }

                if (!is_file($file['tmp_name'])) {
                    return [422, 'No file was uploaded.'];
                }

                if (filesize($file['tmp_name']) > $options['max_size']) {
                    return [413, 'The file is too large.'];
                }

                $extension = strtolower((string) pathinfo((string) $file['name'], PATHINFO_EXTENSION));

                // every extension counts: "shell.php.jpg" is refused too
                foreach (array_slice(explode('.', basename(str_replace('\\', '/', (string) $file['name']))), 1) as $part) {
                    if (preg_match($this->executables, $part)) {
                        return [415, 'This type of file is not allowed.'];
                    }
                }

                if ($options['block_active']) {
                    $type = (string) $this->type($file['tmp_name']);

                    if (preg_match($this->active, $extension) || preg_match('#^(text/(html|xml|javascript)|application/(xhtml\+xml|xml|javascript)|image/svg)#', $type)) {
                        return [415, 'This type of file is not allowed.'];
                    }

                    // the detection depends on the version of libmagic: the files that aren't a known binary format are
                    // checked by what they start with
                    if (!preg_match('#^(image|audio|video)/|^application/(pdf|zip)$#', $type)) {
                        $head = (string) @file_get_contents($file['tmp_name'], false, null, 0, 2048);

                        if (preg_match('/<\s*(?:svg|html|script|iframe|body|head|!doctype\s+html|\?xml)/i', $head)) {
                            return [415, 'This type of file is not allowed.'];
                        }
                    }
                }

                if (!empty($options['extensions']) && !in_array($extension, array_map('strtolower', $options['extensions']), true)) {
                    return [415, 'This type of file is not allowed.'];
                }

                if (!empty($options['types'])) {
                    $type = $this->type($file['tmp_name']);

                    $allowed = array_any($options['types'], function ($pattern) use ($type) {
                        // "image/*" allows every image
                        return str_ends_with($pattern, '*')
                            ? str_starts_with((string) $type, substr($pattern, 0, -1))
                            : $type === $pattern;
                    });

                    if (!$allowed) {
                        return [415, 'This type of file is not allowed.'];
                    }
                }

                return null;
            }

            /**
             * Type detected from the content, null without the `fileinfo` extension.
             *
             * @return string|null
             */
            private function type(string $path)
            {
                if (!class_exists('finfo')) {
                    return null;
                }

                $type = (new finfo(FILEINFO_MIME_TYPE))->file($path);

                return false === $type ? null : $type;
            }

            /**
             * Extension of the stored file, empty when there isn't a safe one.
             */
            private function extension(array $file, $type): string
            {
                if (isset($this->extensions[$type])) {
                    return $this->extensions[$type];
                }

                $extension = strtolower((string) pathinfo((string) $file['name'], PATHINFO_EXTENSION));

                return preg_match('/^[a-z0-9]{1,8}$/', $extension) ? $extension : '';
            }

            /**
             * @throws RuntimeException Always, with the `getStatusCode` method
             */
            private function fail(int $status, string $message)
            {
                throw new class ($status, $message) extends RuntimeException {
                    private $status;

                    public function __construct(int $status, string $message)
                    {
                        parent::__construct($message);
                        $this->status = $status;
                    }

                    public function getStatusCode(): int
                    {
                        return $this->status;
                    }
                };
            }

            /**
             * Dispatch an event of the service, when the listener service can do it.
             */
            private function emit(string $name, array $data = [])
            {
                $listener = $this->deps['listener'] ?? null;

                if (is_object($listener) && method_exists($listener, 'emit')) {
                    $listener->emit($name, $data);
                }
            }
        };

        /**
         * Validation of input data.
         *
         * Rules of each field are an array: rules without parameters are values,
         * rules with parameters are keys, custom rules are callables:
         *
         *     [
         *         'email' => ['required', 'email', 'max' => 255],
         *         'age' => ['integer', 'between' => [18, 120]],
         *         'code' => [function ($value, $field, $data) { return ctype_alnum($value) ?: 'must be alphanumeric'; }],
         *     ]
         *
         * Nested fields use dots and `*` for each item of an array, like `address.city`
         * and `items.*.quantity`, errors are listed with the path of each item (`items.0.quantity`).
         *
         * Empty fields (missing, null, empty strings or arrays) are valid unless required.
         *
         * The `unique` and `exists` rules query the `database` service, the `file` rule
         * checks an uploaded file like the `upload` service does:
         *
         *     'email' => ['unique' => ['users', 'email']],                 // no user has this email
         *     'email' => ['unique' => ['users', 'email', $id]],            // ... except the one with this id (updates)
         *     'role_id' => ['exists' => ['roles', 'id']],                  // a role has this id
         *     'avatar' => ['file' => ['max_size' => 1048576, 'types' => ['image/*']]],
         */
        $deps['validator'] = new class ($deps) {
            /**
             * Dynamic set of dependencies, used to retrieve the database and upload services.
             *
             * @var array
             */
            private $deps;

            /**
             * Custom rules, name => [callable, message].
             *
             * @var array
             */
            private $rules = [];

            /**
             * Whether the validated values of `integer`, `numeric` and `boolean` fields are converted.
             *
             * @var bool
             */
            private $cast = false;

            /**
             * Default messages, :field is replaced by the field name, :param by the rule parameter.
             *
             * @var string[]
             */
            private $messages = [
                'required' => 'The :field field is required.',
                'string' => 'The :field field must be a string.',
                'integer' => 'The :field field must be an integer.',
                'numeric' => 'The :field field must be a number.',
                'boolean' => 'The :field field must be true or false.',
                'array' => 'The :field field must be an array.',
                'email' => 'The :field field must be a valid email address.',
                'url' => 'The :field field must be a valid URL.',
                'ip' => 'The :field field must be a valid IP address.',
                'date' => 'The :field field must be a valid date.',
                'datetime' => 'The :field field must be a valid date and time, like 2026-10-25T14:30:00Z.',
                'timezone' => 'The :field field must be a valid time zone.',
                'before' => 'The :field field must be a date before :param.',
                'before_or_equal' => 'The :field field must be a date before or equal to :param.',
                'after' => 'The :field field must be a date after :param.',
                'after_or_equal' => 'The :field field must be a date after or equal to :param.',
                'uuid' => 'The :field field must be a valid UUID.',
                'ulid' => 'The :field field must be a valid ULID.',
                'min' => 'The :field field must be at least :param.',
                'max' => 'The :field field must not be greater than :param.',
                'between' => 'The :field field must be between :min and :max.',
                'in' => 'The selected :field is invalid.',
                'regex' => 'The :field field format is invalid.',
                'same' => 'The :field field must match :param.',
                'confirmed' => 'The :field field confirmation does not match.',
                'unique' => 'The :field has already been taken.',
                'exists' => 'The selected :field is invalid.',
                'file' => 'The :field field must be a valid file.',
                'custom' => 'The :field field is invalid.',
            ];

            /**
             * @param array $deps Dynamic set of dependencies.
             */
            public function __construct(array &$deps = [])
            {
                $this->deps = &$deps;
            }

            /**
             * Add a reusable rule.
             *
             * @param string   $name    Rule name
             * @param callable $check   Receives value, parameter, field name and data, returns true, false or a message
             * @param string   $message Default message
             */
            public function rule(string $name, callable $check, string $message = 'The :field field is invalid.')
            {
                $this->rules[$name] = [$check, $message];
            }

            /**
             * Convert the validated values of `integer`, `numeric` and `boolean` fields
             * to int, int or float and bool, like `"42"` to `42`.
             */
            public function castTypes(bool $cast = true)
            {
                $this->cast = $cast;
            }

            /**
             * Validate the data, returning the validated fields.
             *
             * @param array $data     Data to validate
             * @param array $rules    Rules of each field
             * @param array $messages Custom messages, keys are "field.rule" or "rule"
             *
             * @throws RuntimeException With status code 422 and the `getErrors` method, when the data isn't valid
             */
            public function validate(array $data, array $rules, array $messages = []): array
            {
                $errors = $this->check($data, $rules, $messages);

                if (!empty($errors)) {
                    throw new class ($errors) extends RuntimeException {
                        private $errors;

                        public function __construct(array $errors)
                        {
                            parent::__construct('The given data is invalid.');
                            $this->errors = $errors;
                        }

                        public function getStatusCode(): int
                        {
                            return 422;
                        }

                        /**
                         * Error messages, field => messages.
                         */
                        public function getErrors(): array
                        {
                            return $this->errors;
                        }
                    };
                }

                $validated = array_intersect_key($data, $rules);

                foreach ($validated as $field => $value) {
                    $validated[$field] = $this->cast($value, $rules[$field]);
                }

                foreach ($rules as $field => $fieldRules) {
                    if (array_key_exists($field, $data)) {
                        continue;
                    }

                    foreach ($this->expand((string) $field, $data) as $item) {
                        list($path, $value, $exists) = $item;

                        if (!$exists || 1 === count($path)) {
                            continue;
                        }

                        // nested values
                        $target = &$validated;

                        foreach ($path as $key) {
                            if (!isset($target[$key]) || !is_array($target[$key])) {
                                $target[$key] = [];
                            }

                            $target = &$target[$key];
                        }

                        $target = $this->cast($value, $fieldRules);
                        unset($target);
                    }
                }

                return $validated;
            }

            /**
             * Error messages of each invalid field, empty when the data is valid.
             *
             * @param array $data     Data to validate
             * @param array $rules    Rules of each field
             * @param array $messages Custom messages, keys are "field.rule" or "rule"
             *
             * @return array field => messages
             */
            public function check(array $data, array $rules, array $messages = []): array
            {
                $errors = [];

                foreach ($rules as $field => $fieldRules) {
                    if (!is_array($fieldRules)) {
                        throw new InvalidArgumentException(sprintf('Rules of the "%s" field must be an array.', $field));
                    }

                    foreach ($this->expand((string) $field, $data) as $item) {
                        $path = implode('.', $item[0]);
                        $fieldErrors = $this->checkField($path, $item[1], $fieldRules, $data, $messages, (string) $field);

                        if (!empty($fieldErrors)) {
                            $errors[$path] = $fieldErrors;
                        }
                    }
                }

                return $errors;
            }

            /**
             * Error messages of a field.
             *
             * @param string $field      Field name, or path of a nested field
             * @param mixed  $value      Value of the field
             * @param array  $fieldRules Rules of the field
             * @param array  $data       Data to validate
             * @param array  $messages   Custom messages
             * @param string $pattern    Field name in the rules, like `items.*.quantity`
             *
             * @return string[]
             */
            private function checkField(string $field, $value, array $fieldRules, array $data, array $messages, string $pattern): array
            {
                $errors = [];

                // custom messages of nested fields can use the path or the pattern
                if ($pattern !== $field) {
                    foreach ($messages as $key => $message) {
                        $key = (string) $key;
                        $concrete = $field.substr($key, strlen($pattern));

                        if (str_starts_with($key, $pattern.'.') && !isset($messages[$concrete])) {
                            $messages[$concrete] = $message;
                        }
                    }
                }

                $empty = is_null($value) || '' === $value || [] === $value;

                // the field of a form without a file selected
                if (!$empty && is_array($value) && UPLOAD_ERR_NO_FILE === ($value['error'] ?? null) && (in_array('file', $fieldRules, true) || isset($fieldRules['file']))) {
                    $empty = true;
                }

                if ($empty) {
                    if (in_array('required', $fieldRules, true)) {
                        $errors[] = $this->message('required', null, $field, $messages);
                    }

                    return $errors;
                }

                // sizes are numeric for numeric fields
                $numeric = in_array('integer', $fieldRules, true) || in_array('numeric', $fieldRules, true);

                foreach ($fieldRules as $key => $rule) {
                    if (is_string($key)) {
                        $name = $key;
                        $param = $rule;
                    } elseif (is_string($rule)) {
                        $name = $rule;
                        $param = null;
                    } elseif (is_callable($rule)) {
                        $result = call_user_func($rule, $value, $field, $data);

                        if (true !== $result) {
                            $errors[] = is_string($result)
                                ? $this->replace($result, $field, null)
                                : $this->message('custom', null, $field, $messages);
                        }

                        continue;
                    } else {
                        throw new InvalidArgumentException(sprintf('Invalid rule for the "%s" field.', $field));
                    }

                    if ('required' === $name) {
                        continue;
                    }

                    $result = $this->apply($name, $param, $value, $field, $data, $numeric);

                    if (true !== $result) {
                        $errors[] = is_string($result)
                            ? $this->replace($result, $field, $param)
                            : $this->message($name, $param, $field, $messages);
                    }
                }

                return $errors;
            }

            /**
             * Values of a field, nested fields can have more values (one for each item).
             *
             * @return array [path (keys), value, whether the value exists] for each value
             */
            private function expand(string $field, array $data): array
            {
                // a key containing dots is a field too
                if (array_key_exists($field, $data) || !str_contains($field, '.')) {
                    return [[[$field], $data[$field] ?? null, array_key_exists($field, $data)]];
                }

                $items = [[[], $data, true]];

                foreach (explode('.', $field) as $segment) {
                    $next = [];

                    foreach ($items as $item) {
                        list($path, $value, $exists) = $item;

                        if ('*' !== $segment) {
                            $found = $exists && is_array($value) && array_key_exists($segment, $value);
                            $next[] = [array_merge($path, [$segment]), $found ? $value[$segment] : null, $found];

                            continue;
                        }

                        // each item of an array, none when it's missing
                        if ($exists && is_array($value)) {
                            foreach ($value as $key => $child) {
                                $next[] = [array_merge($path, [$key]), $child, true];
                            }
                        }
                    }

                    $items = $next;
                }

                return $items;
            }

            /**
             * Convert a validated value, when enabled by `castTypes()`.
             *
             * @return mixed
             */
            private function cast($value, array $fieldRules)
            {
                if (!$this->cast || !is_scalar($value) || '' === $value) {
                    return $value;
                }

                if (in_array('boolean', $fieldRules, true)) {
                    return in_array($value, [true, 1, '1', 'true'], true);
                }

                if (in_array('integer', $fieldRules, true)) {
                    return (int) $value;
                }

                if (in_array('numeric', $fieldRules, true) && is_numeric($value)) {
                    return $value + 0;
                }

                return $value;
            }

            /**
             * Apply a rule, returning true, false or a message.
             */
            private function apply(string $name, $param, $value, string $field, array $data, bool $numeric)
            {
                if (isset($this->rules[$name])) {
                    return call_user_func($this->rules[$name][0], $value, $param, $field, $data);
                }

                switch ($name) {
                    case 'string':
                        return is_string($value);

                    case 'integer':
                        return false !== filter_var($value, FILTER_VALIDATE_INT);

                    case 'numeric':
                        return is_numeric($value);

                    case 'boolean':
                        return in_array($value, [true, false, 0, 1, '0', '1', 'true', 'false'], true);

                    case 'array':
                        return is_array($value);

                    case 'email':
                        return is_string($value) && false !== filter_var($value, FILTER_VALIDATE_EMAIL);

                    case 'url':
                        return is_string($value) && false !== filter_var($value, FILTER_VALIDATE_URL);

                    case 'ip':
                        return is_string($value) && false !== filter_var($value, FILTER_VALIDATE_IP);

                    case 'date':
                        if (!is_string($value)) {
                            return false;
                        }

                        if (is_null($param)) {
                            return false !== strtotime($value);
                        }

                        $date = DateTime::createFromFormat('!'.$param, $value);

                        return false !== $date && $date->format($param) === $value;

                    case 'datetime':
                        return $this->isDateTime($value);

                    case 'timezone':
                        return is_string($value) && in_array($value, timezone_identifiers_list(), true);

                    case 'before':
                    case 'before_or_equal':
                    case 'after':
                    case 'after_or_equal':
                        return $this->compareDates($name, $param, $value, $data);

                    case 'uuid':
                        return $this->service('ids')->isUuid($value, $param);

                    case 'ulid':
                        return $this->service('ids')->isUlid($value);

                    case 'min':
                    case 'max':
                    case 'between':
                        $size = $this->size($value, $numeric);

                        if (is_null($size)) {
                            return false;
                        }

                        $limits = 'between' === $name ? array_values((array) $param) : [$param, $param];

                        if ('max' !== $name && $size < $limits[0]) {
                            return false;
                        }

                        return 'min' === $name || $size <= $limits[1];

                    case 'in':
                        return is_scalar($value) && in_array((string) $value, array_map('strval', (array) $param), true);

                    case 'regex':
                        return is_scalar($value) && 1 === preg_match($param, (string) $value);

                    case 'same':
                        return array_key_exists($param, $data) && $data[$param] === $value;

                    case 'confirmed':
                        return array_key_exists($field.'_confirmation', $data) && $data[$field.'_confirmation'] === $value;

                    case 'unique':
                    case 'exists':
                        return $this->lookup($name, $param, $value, $field);

                    case 'file':
                        $reason = $this->service('upload')->check($value, (array) $param);

                        return is_null($reason) ? true : $reason;
                }

                throw new InvalidArgumentException(sprintf('Rule "%s" not defined.', $name));
            }

            /**
             * Whether a value is a date and time of RFC 3339 (the profile of ISO 8601 for the Internet):
             * `2026-10-25T14:30:00Z`, with optional fractions of second and an offset like `+02:00`.
             *
             * @param mixed $value
             */
            private function isDateTime($value): bool
            {
                if (!is_string($value) || !preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})[Tt]([0-9]{2}):([0-9]{2}):([0-9]{2})(?:\.[0-9]+)?(?:[Zz]|[+-]([0-9]{2}):([0-9]{2}))$/D', $value, $match)) {
                    return false;
                }

                // 60 seconds are the leap seconds
                return checkdate((int) $match[2], (int) $match[3], (int) $match[1])
                    && $match[4] <= 23 && $match[5] <= 59 && $match[6] <= 60
                    && (!isset($match[7]) || ($match[7] <= 23 && $match[8] <= 59));
            }

            /**
             * The `before`, `after` and the rules including the equality.
             *
             * @param string $name  Name of the rule
             * @param mixed  $param A date, or the name of another field with a date
             * @param mixed  $value Date to check
             * @param array  $data  Data to validate
             *
             * @return bool
             *
             * @throws InvalidArgumentException When the parameter isn't a date nor a field
             */
            private function compareDates(string $name, $param, $value, array $data): bool
            {
                $time = is_string($value) ? strtotime($value) : false;

                if (false === $time) {
                    return false;
                }

                if (is_string($param) && array_key_exists($param, $data)) {
                    // the other field has its own rules: nothing to compare when it isn't a date
                    $other = is_string($data[$param]) ? strtotime($data[$param]) : false;

                    if (false === $other) {
                        return true;
                    }
                } else {
                    $other = is_string($param) ? strtotime($param) : false;

                    // the name of a field that isn't in the data: nothing to compare
                    if (false === $other && is_string($param) && preg_match('/^[A-Za-z_][A-Za-z0-9_.]*$/D', $param)) {
                        return true;
                    }

                    if (false === $other) {
                        throw new InvalidArgumentException(sprintf('The "%s" rule needs a date or the name of a field, "%s" given.', $name, is_scalar($param) ? $param : gettype($param)));
                    }
                }

                switch ($name) {
                    case 'before':
                        return $time < $other;

                    case 'before_or_equal':
                        return $time <= $other;

                    case 'after':
                        return $time > $other;
                }

                return $time >= $other;
            }

            /**
             * The `unique` and `exists` rules.
             *
             * @param array|string $param Table, or [table, column, ignored value, column of the ignored value]
             */
            private function lookup(string $name, $param, $value, string $field): bool
            {
                $param = array_values((array) $param);

                if (empty($param[0]) || !is_string($param[0])) {
                    throw new InvalidArgumentException(sprintf('The "%s" rule of the "%s" field needs a table.', $name, $field));
                }

                if (!is_scalar($value)) {
                    return false;
                }

                $column = $param[1] ?? $field;
                $idColumn = $param[3] ?? 'id';
                $rows = $this->service('database')->select($param[0], array_unique([$column, $idColumn]), [$column => $value]);

                if ('exists' === $name) {
                    return !empty($rows);
                }

                // the row being updated doesn't count
                if (isset($param[2])) {
                    $rows = array_filter($rows, function ($row) use ($param, $idColumn) {
                        return (string) $row[$idColumn] !== (string) $param[2];
                    });
                }

                return empty($rows);
            }

            private function service(string $name)
            {
                $service = $this->deps[$name];

                return is_callable($service)
                    ? call_user_func($service)
                    : $service;
            }

            /**
             * Size of a value: number of characters, number of items, or the value of numbers.
             *
             * @return float|int|null
             */
            private function size($value, bool $numeric)
            {
                if (is_array($value)) {
                    return count($value);
                }

                if (($numeric || is_int($value) || is_float($value)) && is_numeric($value)) {
                    return $value + 0;
                }

                if (is_string($value)) {
                    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
                }

                return null;
            }

            /**
             * Message of a failed rule, custom messages are checked first.
             */
            private function message(string $name, $param, string $field, array $messages): string
            {
                $message = $messages[$field.'.'.$name]
                    ?? $messages[$name]
                    ?? (isset($this->rules[$name]) ? $this->rules[$name][1] : null)
                    ?? $this->messages[$name];

                return $this->replace($message, $field, $param);
            }

            /**
             * Replace the placeholders of a message.
             */
            private function replace(string $message, string $field, $param): string
            {
                $params = array_values((array) $param);

                return strtr($message, [
                    ':field' => str_replace('_', ' ', $field),
                    // parameters like the options of the `file` rule aren't part of the messages
                    ':param' => implode(', ', array_map('strval', array_filter($params, 'is_scalar'))),
                    ':min' => is_scalar($params[0] ?? null) ? (string) $params[0] : '',
                    ':max' => is_scalar($params[1] ?? null) ? (string) $params[1] : '',
                ]);
            }
        };
    }

    /**
     * Define a GET route, arguments are the same of the framework instance without the method.
     *
     * @param string   $regex    Regular expression used to match requested URL
     * @param callable $callback Function invoked when there's a match
     * @param float    $priority Set `$callback` priority from 0 (high) to ~1.8e308 (low)
     * @param string   $name     Name of the route
     */
    public function get(string $regex, callable $callback, $priority = 0, $name = null)
    {
        return $this($regex, $callback, 'GET', $priority, $name);
    }

    /**
     * Define a POST route, see `get()`.
     */
    public function post(string $regex, callable $callback, $priority = 0, $name = null)
    {
        return $this($regex, $callback, 'POST', $priority, $name);
    }

    /**
     * Define a PUT route, see `get()`.
     */
    public function put(string $regex, callable $callback, $priority = 0, $name = null)
    {
        return $this($regex, $callback, 'PUT', $priority, $name);
    }

    /**
     * Define a PATCH route, see `get()`.
     */
    public function patch(string $regex, callable $callback, $priority = 0, $name = null)
    {
        return $this($regex, $callback, 'PATCH', $priority, $name);
    }

    /**
     * Define a DELETE route, see `get()`.
     */
    public function delete(string $regex, callable $callback, $priority = 0, $name = null)
    {
        return $this($regex, $callback, 'DELETE', $priority, $name);
    }

    public function __invoke()
    {
        // local references used to keep the function body unchanged
        $deploy = &$this->deploy;
        $matches = &$this->matches;
        $deps = &$this->deps;
        $base = &$this->base;
        $responded = &$this->responded;
        $routing = &$this->routing;

        // base path for each route defined once
        if (is_null($base)) {
            $base = quotemeta(rtrim(dirname($_SERVER['SCRIPT_NAME']), '/'));
        }

        // used to shorten code
        $args = func_get_args();

        // used to retrieve currently defined matches
        // http://www.php.net/manual/en/regexp.reference.conditional.php
        // http://stackoverflow.com/questions/14598972/catch-all-regular-expression
        switch (func_num_args()) {
            case 1:
                // Set of utilities
                switch ($args[0]) {
                    case 'router:not-found':
                        if (!empty($_SERVER['REQUEST_URI'])) {
                            // the names of the subpatterns are removed: routes sharing one ({id}) would be a compilation error
                            return '(?!('.preg_replace('/\(\?P?<[a-zA-Z_][a-zA-Z0-9_]*>/', '(?:', implode('|', $matches)).')$).*';
                        }

                        break;
                }

                // using $GLOBALS as a container, variable names must match
                // this regular expression
                // http://www.php.net/manual/en/language.variables.basics.php
                if (is_scalar($args[0]) && preg_match('#^[a-zA-Z_\x7f-\xff][a-zA-Z0-9_\x7f-\xff]*#', $args[0])) {
                    if (!empty($deps['container']) && is_object($deps['container'])) {
                        // if there's a container, use it
                        return $deps['container']->get($args[0]);
                    }

                    return is_callable($deps[$args[0]])
                        ? call_user_func($deps[$args[0]])
                        : $deps[$args[0]];
                }

                break;

            case 2:
                // using $GLOBALS as a container, variable names must match
                // this regular expression
                // http://www.php.net/manual/en/language.variables.basics.php
                if (is_scalar($args[0]) && preg_match('#^[a-zA-Z_\x7f-\xff][a-zA-Z0-9_\x7f-\xff]*#', $args[0])) {
                    // functions used for Dependency Injection and settings
                    if (!empty($deps['container']) && is_object($deps['container'])) {
                        // if there's a container, use it
                        $deps['container']->set($args[0], $args[1]);

                        return;
                    }

                    return $deps[$args[0]] = $args[1];
                }

                break;
        }

        // placeholders like {id} and {id:[0-9]+} are compiled to named subpatterns
        if (func_num_args() >= 2 && is_string($args[0]) && is_object($deps['router'] ?? null) && method_exists($deps['router'], 'compile')) {
            $args[0] = $deps['router']->compile($args[0]);
        }

        // routes can be named using the fifth argument
        if (func_num_args() >= 5 && is_string($args[0]) && !is_null($args[4])) {
            $deps['router']->name($args[4], $args[0]);
        }

        if (!is_null($deploy)) {
            goto invoke_deploy;
        }

        // functions have to be stored only once
        if (empty($_SERVER['REQUEST_URI'])) {
            /**
             * Command line interface for the main function.
             *
             * @param callback $cb       Function invoked when script ends
             * @param int      $priority Set `$cb` priority from 0 (high) to ~1.8e308 (low)
             *
             * @link http://php.net/manual/en/language.types.float.php
             *
             * @return void
             */
            $deploy = function ($cb, $priority = 0) use (&$deploy, &$deps) {
                // Checking well formed call
                assert(is_callable($cb));
                assert(is_numeric($priority));

                if ($priority > 0) {
                    // Recursion is used to set callback priority
                    return register_shutdown_function($deploy, $cb, $priority - 1);
                }

                // the cli service splits the options and injects the services
                $cli = $deps['cli'] ?? null;

                if (is_object($cli) && method_exists($cli, 'isEnabled') && method_exists($cli, 'invoke') && $cli->isEnabled()) {
                    return register_shutdown_function([$cli, 'invoke'], $cb);
                }

                /**
                 * Arguments passed to the script.
                 *
                 * @link http://php.net/manual/en/reserved.variables.argv.php
                 *
                 * @var array
                 */
                $argv = $GLOBALS['argv'];

                $argv[0] = $cb;

                // register_shutdown_function is used to call added functions when script ends
                // http://it2.php.net/manual/en/function.register-shutdown-function.php
                return call_user_func_array('register_shutdown_function', array_values($argv));
            };

            goto invoke_deploy;
        }

        /**
         * Function completing the arguments of a route callback.
         *
         * Parameters without a value from the requested URL receive the service
         * with the same name (like `$request`) or, for classes, an instance made
         * by the container. Route values that PHP can't pass to `int`, `float`,
         * `string` and `bool` parameters (like empty optional subpatterns) are
         * replaced by the default value, or answered with a 404 by the errors service.
         *
         * @param array $args       Arguments from the requested URL
         * @param array $parameters Parameters of the callback, see the router
         *
         * @return array
         */
        $arguments = function (array $args, array $parameters) use (&$deps) {
            $container = $deps['container'] ?? null;
            $container = is_object($container) && method_exists($container, 'has') && method_exists($container, 'get') ? $container : null;

            // services and objects set with a name, settings aren't injected
            $service = function (string $name) use (&$deps, $container) {
                if (array_key_exists($name, $deps)) {
                    $value = $deps[$name];

                    // only factories without arguments are invoked
                    if ($value instanceof Closure) {
                        if ((new ReflectionFunction($value))->getNumberOfRequiredParameters() > 0) {
                            return null;
                        }
                    } elseif (!is_object($value) || is_callable($value)) {
                        return null;
                    }
                } elseif (is_null($container) || !$container->has($name)) {
                    return null;
                }

                if (!is_null($container)) {
                    $value = $container->get($name);
                } elseif ($value instanceof Closure) {
                    $value = $value();
                }

                return is_object($value) ? $value : null;
            };

            foreach ($parameters as $position => $parameter) {
                if ($parameter['variadic']) {
                    break;
                }

                $exists = array_key_exists($position, $args);

                if ($parameter['route'] && $exists) {
                    $value = $args[$position];

                    if (is_null($value) && ($parameter['nullable'] || '' === $parameter['type'])) {
                        continue;
                    }

                    $invalid = is_null($value)
                        || (in_array($parameter['type'], ['int', 'float'], true) && is_string($value) && !is_numeric($value));

                    if (!$invalid) {
                        continue;
                    }

                    if (('' === $value || is_null($value)) && $parameter['optional']) {
                        $args[$position] = $parameter['default'];
                    } elseif ('' === $value && $parameter['nullable']) {
                        $args[$position] = null;
                    } elseif (is_object($deps['errors'] ?? null) && method_exists($deps['errors'], 'isEnabled') && $deps['errors']->isEnabled()) {
                        $deps['errors']->abort(404);
                    }

                    continue;
                }

                if ($exists && !is_null($args[$position])) {
                    continue;
                }

                $value = $service($parameter['name']);

                if (is_null($value) && '' !== $parameter['class'] && !is_null($container) && method_exists($container, 'make')) {
                    if ($container->has($parameter['class']) || class_exists($parameter['class'])) {
                        $value = $container->make($parameter['class']);
                    }
                }

                if (!is_null($value)) {
                    $args[$position] = $value;
                } elseif (!$exists && $parameter['optional']) {
                    // the next parameters can still be injected
                    $args[$position] = $parameter['default'];
                } elseif (!$exists && $parameter['required'] && class_exists('ArgumentCountError')) {
                    // PHP would throw the same error, without the name of the parameter
                    throw new ArgumentCountError(sprintf(
                        'Too few arguments to the callback of the route %s %s: $%s is neither a value of the route nor a service.',
                        $_SERVER['REQUEST_METHOD'],
                        parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH),
                        $parameter['name']
                    ));
                } elseif (!$exists) {
                    break;
                }
            }

            return $args;
        };

        /**
         * Function invoking route callbacks.
         *
         * The route parameters are exposed by the request service, the first
         * response returned by a callback is sent and the next callbacks are skipped.
         * Arrays and JsonSerializable objects returned by a callback are sent as JSON responses.
         *
         * @param callback $cb         Route callback
         * @param array    $args       Arguments of the callback
         * @param array    $params     Named route parameters
         * @param array    $parameters Parameters of the callback
         *
         * @return void
         */
        $dispatch = function ($cb, array $args, array $params, array $parameters = []) use (&$deps, &$responded, &$routing, $arguments) {
            // the output of all the callbacks is buffered until the end of
            // the script, so a response can set status and headers after it
            static $level = null;

            if (is_null($level) && ob_start()) {
                $level = ob_get_level();
            }

            $errors = $deps['errors'] ?? null;

            if ($responded || (is_object($errors) && method_exists($errors, 'hasSent') && $errors->hasSent())) {
                return;
            }

            // with the first match mode, a route already invoked skips the next ones
            $router = $deps['router'] ?? null;

            if (is_object($router) && method_exists($router, 'isFirstMatch') && $router->isFirstMatch()) {
                if (!empty($routing['invoked'])) {
                    return;
                }

                $routing['invoked'] = true;
            }

            if (!empty($deps['request']) && is_object($deps['request']) && method_exists($deps['request'], 'setParams')) {
                $deps['request']->setParams($params);
            }

            ob_start();

            try {
                $result = call_user_func_array($cb, $arguments($args, $parameters));

                if ((is_array($result) || $result instanceof JsonSerializable) && !empty($deps['response'])) {
                    $response = is_callable($deps['response']) ? call_user_func($deps['response']) : $deps['response'];
                    $result = $response->json($result);
                }
            } catch (Throwable $exception) {
                if (!is_object($errors) || !method_exists($errors, 'isEnabled') || !$errors->isEnabled()) {
                    ob_end_flush();

                    throw $exception;
                }

                // the output of the route callbacks is replaced by the error response
                while (ob_get_level() > (int) $level) {
                    ob_end_clean();
                }

                if (!is_null($level) && ob_get_level() === $level) {
                    ob_clean();
                }

                $responded = true;
                $errors->send($errors->handle($exception));

                return;
            }

            $output = ob_get_clean();

            if (!is_object($result) || !method_exists($result, 'send')) {
                echo $output;

                return;
            }

            $responded = true;

            // the output of the callback is the beginning of the response body
            if ('' !== $output && method_exists($result, 'body') && method_exists($result, 'setBody')) {
                $result->setBody($output.$result->body());
                $output = '';
            }

            $result->send();
            echo $output;
        };

        /**
         * Function invoked after the routing, when no route matches the
         * request the errors service (if enabled) sends a 404 or 405 response,
         * when CORS is enabled OPTIONS requests are answered by the router.
         *
         * @return void
         */
        $emit = function (string $name, array $data) use (&$deps) {
            $listener = $deps['listener'] ?? null;

            if (is_object($listener) && method_exists($listener, 'emit')) {
                $listener->emit($name, $data);
            }
        };

        $finalize = function () use (&$finalize, &$routing, &$deps, &$responded, $emit) {
            if ($routing['pending'] > 0) {
                // routes with a priority are matched later
                return register_shutdown_function($finalize);
            }

            $errors = $deps['errors'] ?? null;

            if ($routing['matched'] || $responded || (is_object($errors) && method_exists($errors, 'hasSent') && $errors->hasSent())) {
                return;
            }

            $router = $deps['router'] ?? null;
            $cors = $deps['cors'] ?? null;

            // preflight requests, the CORS headers are sent by the cors service
            if (
                'OPTIONS' === strtoupper($_SERVER['REQUEST_METHOD']) &&
                !empty($routing['methods']) &&
                is_object($cors) &&
                method_exists($cors, 'isEnabled') &&
                $cors->isEnabled() &&
                is_object($router) &&
                method_exists($router, 'options') &&
                !headers_sent()
            ) {
                $router->options($routing['methods'])->send();

                return;
            }

            $emit('router:notfound', [
                'method' => $_SERVER['REQUEST_METHOD'],
                'path' => parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH),
                'allowed' => array_values(array_unique($routing['methods'])),
            ]);

            if (
                !is_object($errors) ||
                !method_exists($errors, 'isEnabled') ||
                !$errors->isEnabled()
            ) {
                return;
            }

            $errors->send($errors->notFound($routing['methods']));
        };

        /**
         * Function used as a router.
         *
         * @param string   $regex    Regular expression used to match requested URL
         * @param callback $cb       Function invoked when there's a match
         * @param string   $method   Request method(s)
         * @param float    $priority Set `$cb` priority from 0 (high) to ~1.8e308 (low)
         *
         * @link http://php.net/manual/en/language.types.float.php
         *
         * @return void
         */
        $deploy = function ($regex, $cb, $method = 'GET', $priority = 0) use (&$deploy, &$deps, &$matches, &$routing, $base, $dispatch, $finalize, $emit) {
            // Checking well formed call
            assert(is_string($regex));
            assert(is_callable($cb));
            assert(is_string($method));
            assert(is_numeric($priority));

            // stored as unique, the regex is the key: a hash of it could collide with another route
            $matches[$regex] = $regex;

            if (!$routing['finalizer']) {
                register_shutdown_function($finalize);
                $routing['finalizer'] = true;
            }

            if ($priority > 0) {
                ++$routing['pending'];

                // Recursion is used to set callback priority
                return register_shutdown_function(function () use (&$deploy, &$routing, $regex, $cb, $method, $priority) {
                    --$routing['pending'];

                    return $deploy($regex, $cb, $method, $priority - 1);
                });
            }

            if (preg_match('#^'.$base.$regex.'$#', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), $submatches)) {
                $router = $deps['router'] ?? null;
                $requested = $_SERVER['REQUEST_METHOD'];

                if ('HEAD' === $requested && is_object($router) && method_exists($router, 'isMatchingHead') && $router->isMatchingHead() && preg_match('#'.$method.'#', 'GET')) {
                    $requested = 'GET';
                }

                if (!preg_match('#'.$method.'#', $requested)) {
                    // used for the 405 response
                    $routing['methods'][] = $method;

                    return;
                }

                $routing['matched'] = true;

                $emit('router:matched', [
                    'method' => $_SERVER['REQUEST_METHOD'],
                    'path' => parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH),
                    'regex' => $regex,
                ]);

                // Named subpatterns are allowed
                // http://it2.php.net/manual/en/regexp.reference.subpatterns.php
                $named = [];
                $values = [];
                $skip = false;

                // If matches is provided, then it is filled with the results of search.
                // $submatches[0] will contain the text that matched the full pattern,
                // $submatches[1] will have the text that matched the first captured parenthesized
                // subpattern, and so on: the value of a named subpattern is listed
                // with its name and then with its number.
                foreach ($submatches as $key => $value) {
                    if (is_string($key)) {
                        $named[$key] = $value;
                        $values[$key] = $value;
                        $skip = true;
                    } elseif ($skip || 0 === $key) {
                        $skip = false;
                    } else {
                        $values[] = $value;
                    }
                }

                $submatches = $values;

                // Wrappers (like protected routes) expose the wrapped callback,
                // so its parameters can be used for named subpatterns.
                $target = is_object($cb) && method_exists($cb, 'getCrystalCallable')
                    ? $cb->getCrystalCallable()
                    : $cb;

                // Snippet used to extract parameter from a callable object.
                if ((is_string($target) && function_exists($target)) || $target instanceof Closure) {
                    $reflector = new ReflectionFunction($target);
                } elseif (is_array($target)) {
                    $reflector = new ReflectionMethod($target[0], $target[1]);
                } elseif (is_object($target)) {
                    $reflector = new ReflectionMethod($target, '__invoke');
                } else {
                    $reflector = new ReflectionMethod($target);
                }
                $params = [];

                foreach ($reflector->getParameters() as $parameter) {
                    // reset to prevent key value
                    $params[$parameter->name] = null;
                }

                // user can use named parameters only if explicitly requested
                $byName = (bool) array_intersect(array_keys($params), array_keys($submatches));

                if ($byName) {
                    $submatches = array_merge($params, $submatches);
                }

                $values = array_values($submatches);

                // parameters of the callback, used to convert the route values
                // and to inject the services when invoking it
                $parameters = [];

                foreach ($reflector->getParameters() as $position => $parameter) {
                    $type = $parameter->getType();
                    $typeName = is_null($type) ? '' : (method_exists($type, 'getName') ? $type->getName() : (string) $type);
                    $builtin = !is_null($type) && method_exists($type, 'isBuiltin') && $type->isBuiltin();
                    $optional = $parameter->isOptional() && $parameter->isDefaultValueAvailable();

                    $parameters[] = [
                        'name' => $parameter->name,
                        // whether the value comes from the requested URL
                        'route' => $byName ? array_key_exists($parameter->name, $named) : $position < count($values),
                        'type' => $builtin ? $typeName : '',
                        'class' => (is_null($type) || $builtin) ? '' : $typeName,
                        'nullable' => is_null($type) || $type->allowsNull(),
                        'optional' => $optional,
                        'default' => $optional ? $parameter->getDefaultValue() : null,
                        'variadic' => $parameter->isVariadic(),
                        // missing values of the PHP functions are reported by PHP
                        'required' => !$parameter->isOptional() && $parameter->getDeclaringFunction()->isUserDefined(),
                    ];
                }

                // register_shutdown_function is used to call added functions when script ends
                // http://it2.php.net/manual/en/function.register-shutdown-function.php
                return register_shutdown_function($dispatch, $cb, $values, $named, $parameters);
            }
        };

        // invoking deploy
        invoke_deploy:
        return call_user_func_array($deploy, $args);
    }
};
