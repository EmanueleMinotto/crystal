The `session` service is a small wrapper of the native [sessions](https://www.php.net/manual/en/book.session.php), used by [[Authentication]] and [[CSRF]] too.

```php
$mf->get('/visits', function ($session) {
    $visits = $session->get('visits', 0) + 1;
    $session->set('visits', $visits);

    echo 'Visits: '.$visits;
});
```

## Methods

```php
$session = $mf('session');

$session->set('cart', [42]);
$session->get('cart', []); // [42], or [] when missing
$session->has('cart');     // true
$session->remove('cart');

$session->regenerate();    // new session identifier, values are kept
```

## Flash messages

`flash()` stores a value for the current request and the next one, like a message shown after a redirect:

```php
$mf->post('/settings', function ($request, $response, $session) {
    // save the settings...

    $session->flash('notice', 'Settings saved.');

    return $response->redirect('/settings');
});

$mf->get('/settings', function ($session) {
    $notice = $session->getFlash('notice'); // null on the next pages

    if (!is_null($notice)) {
        echo '<p class="notice">'.htmlspecialchars($notice).'</p>';
    }

    echo '<form method="post">...</form>';
});
```

Flash values are removed when a request after the next one uses the session.

### The values of a form

When a form is invalid, `flashInput()` keeps its values for the next request, to show the form again with them (fields containing `password` aren't stored; the second argument lists others to leave out, like `flashInput($request->input(), ['card_number', 'token'])`):

```php
$mf->post('/contact', function ($request, $response, $session, $validator) {
    $errors = $validator->check($request->input(), ['email' => ['required', 'email']]);

    if (!empty($errors)) {
        $session->flash('errors', $errors);
        $session->flashInput($request->input());

        return $response->redirect('/contact');
    }

    // send the message...
});
```

```html
<input name="email" value="<?php echo $this->e($session->old('email', '')); ?>">
```

### Reading a value once

`pull()` returns a value and removes it:

```php
$cart = $session->pull('cart', []);
```

## How the session works

-   it starts only when needed, with `httponly` cookies, `samesite=Lax` (unless configured otherwise) and `secure` on HTTPS
-   reading a request without the session cookie doesn't start it, so pages that only check the login don't create a session per visitor
-   cookies go out with the headers: route output is buffered, but print nothing **before** the routes (see the [[F.A.Q.|F.A.Q.]])
-   on the command line sessions aren't used: values stay in memory

The native session settings still apply, e.g. to change the name of the cookie:

```php
ini_set('session.name', 'my_app');
ini_set('session.gc_maxlifetime', '7200'); // seconds
```

The name can have the `__Host-` prefix (`ini_set('session.name', '__Host-sid')`): browsers then accept the cookie only over HTTPS, for the whole host and set by the host itself, so skip it in development over plain `http`.
