<?php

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
