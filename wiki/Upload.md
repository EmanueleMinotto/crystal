The `upload` service checks the files sent by a form and stores them with a name chosen by the server.
The name, the type and the size sent by the client can't be trusted: the service reads the size and the type from the file itself.

## Storing a file

The form needs `method="post"` and `enctype="multipart/form-data"`:

```html
<form method="post" action="/avatar" enctype="multipart/form-data">
    <input type="file" name="avatar">
    <button>Upload</button>
</form>
```

`store($file, $directory, $options = [])` takes the file from `$request->file()`:

`index.php`:

```php
<?php

$mf = require __DIR__.'/crystal.php';

$mf('errors')->enable();

$mf->post('/avatar', function ($request, $response, $upload) {
    $file = $upload->store($request->file('avatar'), __DIR__.'/storage/avatars', [
        'types' => ['image/png', 'image/jpeg'],
        'max_size' => 1048576, // 1 MB
    ]);

    return $response->created(['file' => $file['name'], 'size' => $file['size']]);
});
```

It returns the stored file:

| Key | Value |
| --- | --- |
| `name` | the name on disk: 32 random hexadecimal characters and an extension, like `9f2c...e1.png` |
| `path` | the full path |
| `original` | the name sent by the client, without directories: show it, don't use it as a path |
| `type` | the type detected from the content, like `image/png` (`null` without the `fileinfo` extension) |
| `size` | the size in bytes |

The directory is created when it doesn't exist.
Save `name` (and `original` if you need it) in the [[Database]]: the random name never collides and can't overwrite a file.

## Options

| Option | Description |
| --- | --- |
| `max_size` | maximum size in bytes, 2 MB by default (PHP has its own limits too: `upload_max_filesize` and `post_max_size`) |
| `types` | allowed types, detected from the content: `image/png`, or `image/*` for every image. Any type by default |
| `extensions` | allowed extensions of the name sent by the client, like `['csv']`. Any by default |

Unknown options throw an `InvalidArgumentException`.
The type is checked on the content, so a PHP script renamed to `photo.png` isn't an image.
Without the `fileinfo` extension the type can't be detected and the `types` option refuses every file.

## Errors

A refused file throws an exception with a `getStatusCode()` method, so the [[Errors]] service answers with the status and the message:

| Status | When |
| --- | --- |
| `422` | no file, a partial upload or a wrong field (like `name="avatar[]"`) |
| `413` | the file is larger than `max_size` or than the limits of PHP |
| `415` | the type or the extension isn't allowed |
| `500` | the server can't receive or store the file (missing temporary directory, directory not writable) |

To show the error in a form instead, use `check()`: it takes the same arguments (without the directory) and returns the message, or `null` when the file is valid.

```php
$error = $mf('upload')->check($request->file('avatar'), ['types' => ['image/*']]);

if (!is_null($error)) {
    // show $error
}
```

## Security

-   the stored name is random and its extension comes from the detected type (or from the client name for the types it doesn't know): a client can't choose where or how the file is stored
-   the extensions of the files a server runs (`php`, `phtml`, `phar`, `cgi`, `sh`, `exe`, `htaccess` and others) are always refused, in every part of the name: `shell.php.jpg` is refused too
-   store the files **outside the document root** when they're private, or in a directory where the server doesn't run scripts, and send them with a route (see the download example in [[Request Response]])
-   don't trust `original` in paths or HTML: escape it
-   the file is moved with `move_uploaded_file()`, so a path sent by the client can't point to another file; only the command line (where there are no uploads, like in the tests) moves a plain file
