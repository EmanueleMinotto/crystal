The `template` service renders PHP files: templates are plain PHP and HTML, with layouts and sections.

`templates/hello.html.php`:

```html
<!doctype html>
<html>
    <body>
        <p>Hello <?php echo $this->e($name); ?>!</p>
    </body>
</html>
```

```php
$mf->get('/hello/{name}', function ($name, $template) {
    echo $template->render(__DIR__.'/templates/hello.html.php', ['name' => $name]);
});

// GET /hello/Alice
// <p>Hello Alice!</p>
```

`render($file, $data)` returns the output as a string: the keys of `$data` are the template variables, and `$this` is the template service.
Files are found by path or in the [`include_path`](https://www.php.net/manual/en/ini.core.php#ini.include-path).

## Directory and shared data

`setDirectory()` resolves relative paths in a directory (and the `.html.php` extension is optional), and `share()` makes values available in every template:

```php
$template = $mf('template');
$template->setDirectory(__DIR__.'/templates');
$template->share('csrf', $mf('csrf'));
$template->share(['site' => 'My blog', 'year' => date('Y')]);

$mf->get('/hello/{name}', function ($name, $template) {
    echo $template->render('hello', ['name' => $name]); // templates/hello.html.php
});
```

Values passed to `render()` win over shared ones with the same name. Layouts and partials are found in the directory too, and absolute paths are used as they are.

## Escaping

**Always escape** the values you print in HTML with `$this->e()`, so they can't inject tags or scripts ([XSS](https://owasp.org/www-community/attacks/xss/)):

```html
<p><?php echo $this->e($comment); ?></p>
<a href="<?php echo $this->e($url); ?>" title="<?php echo $this->e($title); ?>">Link</a>
```

A `<script>` in `$comment` is shown as text, not run.
`e()` uses `htmlspecialchars` with `ENT_QUOTES`, so it's safe in attributes too; arrays and objects without `__toString` throw `InvalidArgumentException`.
Outside templates, use `$mf('template')->e($value)`.

## Loops and conditions

PHP's [alternative syntax](https://www.php.net/manual/en/control-structures.alternative-syntax.php) keeps templates readable:

```html
<?php if (empty($posts)): ?>
    <p>No posts yet.</p>
<?php else: ?>
    <ul>
        <?php foreach ($posts as $post): ?>
            <li><a href="/posts/<?php echo $this->e($post['id']); ?>"><?php echo $this->e($post['title']); ?></a></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
```

## Partials

A template can render other templates:

```html
<?php foreach ($posts as $post): ?>
    <?php echo $this->render(__DIR__.'/partials/post.html.php', ['post' => $post]); ?>
<?php endforeach; ?>
```

## Layouts and sections

`$this->layout()` wraps a template in a layout: the template output is the layout's `content` section, and other sections are captured between `$this->start()` and `$this->stop()`.

`templates/layout.html.php`:

```html
<!doctype html>
<html lang="<?php echo $this->e($lang); ?>">
    <head>
        <title><?php echo $this->section('title', 'My site'); ?></title>
    </head>
    <body>
        <?php echo $this->section('content'); ?>
    </body>
</html>
```

`templates/page.html.php`:

```html
<?php $this->layout(__DIR__.'/layout.html.php', ['lang' => 'en']); ?>

<?php $this->start('title'); ?>Hello <?php echo $this->e($name); ?><?php $this->stop(); ?>

<p>Hello <?php echo $this->e($name); ?>!</p>
```

```php
echo $mf('template')->render(__DIR__.'/templates/page.html.php', ['name' => 'Alice']);
```

-   the layout gets the template data plus the data passed to `$this->layout()`, and layouts can use other layouts
-   `$this->section($name, $default)` returns `$default` when the section isn't defined
-   a template's section wins over the same section of its layouts
-   `content` is reserved, and an unclosed section throws `LogicException`

## Errors

-   a missing template throws `InvalidArgumentException`
-   if a template throws, its partial output is discarded and the exception propagates
-   data can't overwrite the engine internals (like a `this` key)

## Other uses

The output is a string, so it also works for the body of an email (see [[Mailer]]):

```php
$mf('mailer')->send([
    'to' => 'alice@example.com',
    'subject' => 'Welcome!',
    'html' => $mf('template')->render(__DIR__.'/templates/emails/welcome.html.php', ['name' => 'Alice']),
]);
```
