The `auth` service logs users in with native [sessions](https://www.php.net/manual/en/book.session.php) and [password hashing](https://www.php.net/manual/en/book.password.php), protects routes and authorizes actions with gates.
Users can be arrays or objects stored anywhere: only the user identifier goes in the session.

```php
$mf('database')::setPdo(new PDO('sqlite:'.__DIR__.'/app.sqlite'));
$mf('auth')->useDatabase('users', 'email'); // the "users" table, with "id", "email" and "password" columns

$mf->post('/login', function ($request, $response, $auth) {
    if (!$auth->attempt($request->input('email', ''), $request->input('password', ''))) {
        return $response->redirect('/login?failed=1');
    }

    return $response->redirect('/account');
});

$mf->get('/account', $mf('auth')->protect(function ($auth) {
    echo 'Hello '.htmlspecialchars($auth->user()['email']);
}));
```

The [website with login](Cookbook-Website-With-Login) of the [[Cookbook]] is a complete example, with forms and [[CSRF]] protection.

## Users

### From the database

```php
$auth = $mf('auth');

$auth->useDatabase('users', 'email');       // table and column used to log in
$auth->setFields('uid', 'pass');            // when the columns aren't "id" and "password"
```

Store passwords hashed:

```php
$mf('database')->create('users', [
    'email' => 'alice@example.com',
    'password' => $mf('auth')->hash('secret'), // password_hash() with PASSWORD_DEFAULT
]);
```

Outdated hashes are updated automatically after a successful login.

### From anywhere else

Two callbacks load the users and return `null` when the user doesn't exist:

```php
$mf('auth')->setProvider(
    // the user of the session
    function ($id) { return find_user_by_id($id); },
    // used by attempt(): find the user by email, username, ...
    function ($email) { return find_user_by_email($email); }
);

// optional: store the hashes updated after a login
$mf('auth')->onRehash(function ($user, $hash) {
    // store $hash as the new user password
});
```

`needsRehash($hash)` tells whether a stored hash was made with an old algorithm or cost, the `onRehash()` callback is called by `attempt()` when it does.

## Logging in and out

```php
$auth = $mf('auth');

$auth->attempt($email, $password); // true when the credentials are valid, the user is logged in
$auth->login($user);               // log in without checking credentials, e.g. after a registration
$auth->logout();

$auth->check(); // true when authenticated
$auth->user();  // the current user or null
$auth->id();    // the current user identifier or null

$auth->verify('secret', $hash);    // password_verify()
```

```php
$mf->post('/logout', function ($auth, $response) {
    $auth->logout();

    return $response->redirect('/');
});
```

Login and logout regenerate the session identifier (and the [[CSRF]] token) to prevent session fixation.
The user identifier is stored in the session under the `crystal_auth` key: `setSessionKey('name')` changes it, for an application with other keys of its own.
On the command line sessions aren't used: the user stays in memory for the execution.

## Protecting routes

`protect()` wraps a callback that runs only for authenticated users.
Guests get an empty 401, or the response of the second callback:

```php
$auth = $mf('auth');

// APIs: 401 for guests
$mf->get('/api/me', $auth->protect(function ($auth) {
    return ['email' => $auth->user()['email']];
}));

// websites: guests go to the login page
$mf->get('/account', $auth->protect(function () {
    echo 'Your account';
}, function () use ($mf) {
    return $mf('response')->redirect('/login');
}));
```

### Login page

`setLoginUrl()` redirects the guests of protected routes to the login page instead of answering 401, and `intended()` sends them back after the login:

```php
$auth->setLoginUrl('/login');

$mf->get('/account', $auth->protect(function () {
    echo 'Your account';
})); // guests are redirected to /login

$mf->post('/login', function ($request, $auth) {
    if ($auth->attempt($request->string('email'), $request->string('password'))) {
        return $auth->intended('/account'); // the page requested before the login, or /account
    }

    // ...
});
```

-   it applies to `protect()` without the second callback and to `middleware()`; `loginRedirect()` returns that redirect (`null` when it doesn't apply) to use it in your own code
-   requests asking for JSON and requests with a bearer token still get a 401
-   only `GET` requests are remembered, and `intended()` accepts only paths of your website

### Middleware

With [[Middleware]], `$auth->middleware()` answers 401 to guests and `$auth->middleware('post:edit')` answers 403 when the gate denies; the gate receives the user and the request:

```php
$auth->define('post:edit', function ($user, $request) use ($mf) {
    $post = $mf('database')->read('posts', $request->param('id'));

    return $post && $post['author_id'] === $user['id'];
});

$mf->get('/posts/{id:[0-9]+}/edit', $mf('middleware')->wrap(function (int $id) {
    echo 'Editing post '.$id;
}, $auth->middleware('post:edit')));
```

A middleware that sends guests to the login page:

```php
$loginRequired = function ($request, callable $next) use ($mf) {
    return $mf('auth')->check() ? $next() : $mf('response')->redirect('/login');
};

$mf('router')->group('/account', function ($route) {
    $route->get('', $showAccount);
    $route->get('/orders', $listOrders);
}, [$loginRequired]);
```

## Gates

A gate is a callback receiving the current user and the arguments of `can()`.
Guests are never authorized, and an undefined gate throws an exception.

```php
$auth->define('admin', function ($user) {
    return 'admin' === $user['role'];
});

$auth->define('post:edit', function ($user, $post) {
    return $user['id'] === $post['author_id'];
});

if ($auth->can('post:edit', $post)) {
    // ...
}
```

`protect()` can check a gate too (third argument), which receives the arguments of the route callback; the answer is 403 when it denies:

```php
$auth->define('team:member', function ($user, $team) {
    return is_team_member($user, $team);
});

$mf->get('/teams/{team}', $auth->protect(function ($team) {
    echo 'Team '.$team;
}, null, 'team:member'));
```

## Throttling

Failed logins can be limited for each identifier and IP address, using the [[Cache]]:

```php
$mf('cache')::setDriver('filename', __DIR__.'/cache');

$auth->throttle(5, 60); // 5 failed attempts, then locked for 60 seconds

$mf->post('/login', function ($request, $auth) {
    if ($auth->attempt($request->input('email', ''), $request->input('password', ''))) {
        // ...
    }

    $seconds = $auth->lockedFor($request->input('email', ''));

    echo $seconds > 0
        ? "Too many attempts, retry in $seconds seconds"
        : 'Invalid credentials';
});
```

While locked, even valid credentials are refused; a successful login resets the count.
Failed attempts are counted like the hits of the [[Rate Limiting]]: without losses on the APCu, array, filesystem, Memcached and Redis [[Cache]] drivers, without locks (so approximately, when many requests arrive at once) on the database and chain drivers and custom ones. With the first ones an attempt is counted before the password is verified, so parallel requests over the limit are refused too, even with valid credentials.
For other requests, like an API, see [[Rate Limiting]].

## Remember me

A cookie keeps users logged in after the session ends:

```php
$auth->rememberWithDatabase(); // table "crystal_remember_tokens", created on first use

$auth->attempt($email, $password, true); // true: remember the user
$auth->login($user, true);
```

The cookie has a selector to find the token and a validator stored hashed, so a leaked table can't log anyone in.
A token works once and is replaced after each use; expired and invalid tokens are refused, and logout removes the one of the current device.

When a browser sends two requests with the same cookie at once (a page and its Ajax calls), the second one doesn't find the token the first one replaced and its response removes the cookie. `$auth->keepUnknownRememberCookie()` leaves the cookie alone in that case: the response of the first request has the new one. Cookies with a wrong validator or an expired token are removed anyway.

The tokens of the users who never came back are removed from the table when they expire (one login in twenty does it).

The cookie is called `crystal_remember`, `setRememberCookie('name')` changes it.

A different storage:

```php
$auth->setRememberProvider(
    function ($selector, $hash, $userId, $expires) { /* store the token */ },
    function ($selector) { /* return ['hash' => ..., 'user_id' => ..., 'expires' => ...] or null */ },
    function ($selector) { /* remove the token */ },
    2592000 // lifetime in seconds, 30 days by default
);
```

## API tokens

Requests with an `Authorization: Bearer <token>` header are authenticated without sessions:

```php
$token = $auth->generateToken(); // give it to the user once
$hash = $auth->hashToken($token); // and store only the hash

// with the database: the third argument is the column with the hashed tokens
$auth->useDatabase('users', 'email', 'api_token');

// or with a callback
$auth->setTokenProvider(function ($token) use ($auth) {
    return find_user_by_api_token($auth->hashToken($token));
});

$auth->user();     // the user of the token
$auth->viaToken(); // true
```

```bash
curl -H 'Authorization: Bearer 3f9c...' https://example.com/api/me
```

With a bearer token, the session and the remember-me cookie are ignored, even if the token is invalid.

## Two-factor authentication

Authenticator apps (Google Authenticator, Authy, 1Password, ...) use time based one-time passwords, TOTP ([RFC 6238](https://www.rfc-editor.org/rfc/rfc6238)).
The service generates the secret and verifies the codes; where to store the secret and when to ask for the code is up to you, as an extra step after `attempt()`.

```php
// 1. the user enables it: a new secret, stored (in a "totp_secret" column) and shown as a QR code
$secret = $auth->generateSecret();
$uri = $auth->totpUri($secret, $user['email'], 'My App'); // otpauth://totp/My%20App:...?secret=...&issuer=My%20App

// 2. the user types the code of the app to confirm that it works
if ($auth->verifyTotp($secret, $request->input('code', ''))) {
    $database->update('users', ['totp_secret' => $secret], $user['id']);
}
```

`$uri` is the content of a QR code, made by a library or a service; users can also type the secret (Base32) in the app.
Don't send the URI to a QR code service you don't control: it contains the secret.

At the login, keep the user logged out until the code is valid:

```php
$mf->post('/login/code', function ($request, $response, $auth, $session, $database) {
    $user = $database->read('users', $session->get('pending_user'));

    $valid = $auth->verifyTotp($user['totp_secret'], $request->input('code', ''), ['after' => $user['totp_step']], $step);

    if (!$valid) {
        return $response->redirect('/login/code?failed=1');
    }

    // the same code can't be used twice
    $database->update('users', ['totp_step' => $step], $user['id']);
    $session->remove('pending_user');
    $auth->login($user);

    return $auth->intended();
});
```

-   `verifyTotp($secret, $code, $options, &$step)` accepts the code of the current 30 seconds period and of the previous and next ones (`window`), for clocks out of sync; `step` receives the period of the accepted code, and `after` refuses that step and the previous ones
-   the other options (`time`, `digits`, `period`, `algorithm`) are those of `totp($secret, $options)`, which returns the current code; apps support only the defaults (6 digits, 30 seconds, SHA-1)
-   `hotp($secret, $counter)` is the counter based variant ([RFC 4226](https://www.rfc-editor.org/rfc/rfc4226))
-   invalid secrets or algorithms throw `InvalidArgumentException`
-   a code has only a million values: limit the attempts (see [[Rate Limiting]]) and give users recovery codes (random tokens, stored with `hashToken()`) for when they lose the phone

## Events

With the [[Event Listener]], the service dispatches:

| Event | Properties |
| --- | --- |
| `auth:login` | `$event->user` (remember-me logins too) |
| `auth:logout` | `$event->user` |
| `auth:failed` | `$event->identifier` (used in `attempt`) |
| `auth:lockout` | `$event->identifier` (used in `attempt`) |

```php
$mf('listener')->on('auth:failed', function ($event) use ($mf) {
    $mf('logger')->warning('Login failed for {identifier}', ['identifier' => $event->identifier]);

    return $event;
});
```
