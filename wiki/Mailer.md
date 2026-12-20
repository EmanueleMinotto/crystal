The `mailer` service sends emails with text, HTML and attachments, using `mail()` or an SMTP server.

```php
$mf('mailer')->setDriver('smtp', [
    'host' => 'smtp.example.com',
    'port' => 587,
    'username' => 'noreply@example.com',
    'password' => 'secret',
    'encryption' => 'tls',
]);
$mf('mailer')->setDefaults(['from' => ['noreply@example.com' => 'Example']]);

$mf->post('/password-reset', function ($request, $mailer) {
    $data = $request->validate(['email' => ['required', 'email']]);

    $mailer->send([
        'to' => $data['email'],
        'subject' => 'Reset your password',
        'text' => 'Open this link to choose a new password: https://example.com/reset?token=...',
    ]);

    echo 'Check your inbox!';
});
```

## Sending an email

A message is an array:

```php
$mf('mailer')->send([
    'from' => ['noreply@example.com' => 'Example'],
    'to' => ['alice@example.com' => 'Alice', 'bob@example.com'],
    'cc' => 'carol@example.com',
    'bcc' => 'dave@example.com',
    'reply_to' => 'support@example.com',
    'subject' => 'Welcome!',
    'text' => 'Hello Alice',
    'html' => '<p>Hello <strong>Alice</strong></p>',
    'headers' => ['X-Mailer' => 'crystal'],
    'attachments' => [
        '/path/to/invoice.pdf',
        ['content' => 'foo,bar', 'name' => 'data.csv', 'type' => 'text/csv'],
    ],
]);
```

-   `from`: exactly one sender address
-   `to`, `cc`, `bcc`, `reply_to`: an address, a list, or an `address => name` array; at least one recipient
-   `subject`: non-ASCII subjects and names are encoded ([RFC 2047](https://www.rfc-editor.org/rfc/rfc2047))
-   `text` and/or `html`: with both, a `multipart/alternative` message is sent
-   `headers`: more headers, as `name => value`
-   `attachments`: file paths, or arrays with `path` (or `content` and `name`) and an optional `type` (`application/octet-stream` by default)

Addresses are checked with [`filter_var`](https://www.php.net/manual/en/function.filter-var.php) and line breaks in headers are rejected to prevent injection: both throw `InvalidArgumentException`.
`send` returns the success reported by the driver.

### Default values

Share values like the sender between messages:

```php
$mailer = $mf('mailer');

$mailer->setDefaults([
    'from' => ['noreply@example.com' => 'Example'],
]);

$mailer->send([
    'to' => 'alice@example.com',
    'subject' => 'Welcome!',
    'text' => 'Hello Alice',
]);
```

### Templates

Render the body with the [[Template Engine]]:

```php
$mf('mailer')->send([
    'to' => 'alice@example.com',
    'subject' => 'Welcome!',
    'text' => 'Hello Alice, welcome!',
    'html' => $mf('template')->render(__DIR__.'/templates/emails/welcome.html.php', ['name' => 'Alice']),
]);
```

## Choosing a driver

Call `setDriver` before the first message. The default is the PHP `mail()` function.

### mail (default)

Uses [`mail`](https://www.php.net/manual/en/function.mail.php), so it depends on `sendmail_path` (or `SMTP` on Windows).

```php
$mailer = $mf('mailer');
$mailer->setDriver('mail');
```

### SMTP

Connects to an SMTP server with `AUTH LOGIN` and encryption (`ssl` for implicit TLS, `tls` for `STARTTLS`; both need [OpenSSL](https://www.php.net/manual/en/book.openssl.php)).

```php
$mailer = $mf('mailer');
$mailer->setDriver('smtp', [
    'host' => 'smtp.example.com',
    'port' => 587,              // 25 by default
    'username' => 'user',       // optional
    'password' => 'secret',     // optional
    'encryption' => 'tls',      // null (default), 'ssl' or 'tls'
    'timeout' => 30,            // seconds, 30 by default
]);
```

SMTP errors are thrown as `RuntimeException`.

### Custom driver

Any object with a `send` method, like one for an HTTP API or to store messages in tests:

```php
$mailer = $mf('mailer');
$mailer->setDriver(new class () {
    public function send(array $message)
    {
        // $message['from']:       sender address
        // $message['recipients']: list of addresses (to, cc and bcc)
        // $message['subject']:    original subject
        // $message['headers']:    encoded headers, as name => value (Bcc excluded)
        // $message['body']:       encoded MIME body

        return true;
    }
});
```

`$mailer->compose($message)` returns the same structure, to inspect a message without sending it.

## Sending in the background

Sending can take seconds: with the [[Queue]] the request answers at once and a worker sends later, retrying failures.

```php
$mf('queue')->handle('send-email', function (array $message) use ($mf) {
    // a job fails when its handler throws: the queue tries again later
    if (!$mf('mailer')->send($message)) {
        throw new RuntimeException('The email was not sent');
    }
});

$mf('queue')->push('send-email', [
    'from' => 'noreply@example.com',
    'to' => 'alice@example.com',
    'subject' => 'Welcome',
    'text' => 'Thanks for signing up.',
]);
```

The payload is stored as JSON: attach paths, not contents.

## Events

With the [[Event Listener]], `send()` dispatches `mailer:sent` (`message`, the array given to `send()`, and `sent`, the result of the driver). Exceptions of the driver have no event.

See the [[Event Listener]] for how to listen to them.
