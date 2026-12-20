The `upload` service checks the files sent by a form and stores them with a server-chosen name.
It doesn't trust the name, type and size sent by the client: it reads size and type from the file.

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

The directory is created if missing. Save `name` (and `original` if needed) in the [[Database]]: the random name doesn't collide and can't overwrite a file.

## Options

| Option | Description |
| --- | --- |
| `max_size` | maximum size in bytes, 2 MB by default (PHP has its own limits too: `upload_max_filesize` and `post_max_size`) |
| `types` | allowed types, detected from the content: `image/png`, or `image/*` for every image; any by default |
| `extensions` | allowed extensions of the client's file name, like `['csv']`; any by default |
| `block_active` | `true` refuses the files a browser runs when it opens them (HTML, SVG, XML, JavaScript), by extension and by detected type; `false` by default |

Unknown options throw `InvalidArgumentException`.
The type comes from the content, so a PHP script renamed to `photo.png` isn't an image.
Without the `fileinfo` extension the type can't be detected and `types` refuses every file.

## Errors

A refused file throws an exception with `getStatusCode()`, so [[Errors]] answers with its status and message:

| Status | When |
| --- | --- |
| `422` | no file, a partial upload or a wrong field (like `name="avatar[]"`) |
| `413` | the file is larger than `max_size` or than the limits of PHP |
| `415` | the type or the extension isn't allowed |
| `500` | the server can't receive or store the file (missing temporary directory, directory not writable) |

To show the error in a form, use `check()`: same arguments (without the directory), returns the message or `null`.

```php
$error = $mf('upload')->check($request->file('avatar'), ['types' => ['image/*']]);

if (!is_null($error)) {
    // show $error
}
```

## Security

-   the stored name is random and its extension comes from the detected type (or the client name for unknown types), so clients can't choose where or how a file is stored
-   executable extensions (`php`, `phtml`, `phar`, `cgi`, `sh`, `exe`, `htaccess` and others) are always refused in any part of the name: `shell.php.jpg` too
-   without `types` or `extensions` only executable extensions are refused: an `.html` or `.svg` file with JavaScript is stored with the extension the client chose (the detected type has none for it), and a web server inside the document root would send it from your domain. Set `types` or `extensions` to what you accept, or `block_active` to refuse these files
-   store private files **outside the document root**, or where the server runs no scripts, and send them with a route (see [[Request Response]])
-   never trust `original` in paths or HTML: escape it
-   files move with `move_uploaded_file()`, so a client path can't point to another file (only the command line, as in tests, moves a plain file)

## Events

With the [[Event Listener]], `store()` dispatches `upload:stored` (`file`: `name`, `path`, `original`, `type` and `size`) once the file is saved.

See the [[Event Listener]] for how to listen to them.
