On the command line, `$mf()` takes a callback without a path, invoked with the script's [arguments](https://www.php.net/manual/en/reserved.variables.argv.php).

`hello.php`:

```php
<?php

$mf = require __DIR__.'/crystal.php';

$mf(function ($name = 'World') {
    echo 'Hello '.$name.'!'.PHP_EOL;
});
```

```bash
$ php hello.php
Hello World!

$ php hello.php Alice
Hello Alice!
```

Give parameters a default, so the script works without arguments.

## Arguments and exit codes

```php
// Usage: php greet.php <name> [<times>]
$mf(function ($name = null, $times = 1) {
    if (is_null($name)) {
        fwrite(STDERR, 'Usage: php greet.php <name> [<times>]'.PHP_EOL);
        exit(1);
    }

    for ($i = 0; $i < (int) $times; ++$i) {
        echo 'Hello '.$name.'!'.PHP_EOL;
    }
});
```

## Using the services

Services work as in the website:

```php
// bin/cleanup.php: removes the sessions older than a week
$mf = require __DIR__.'/../crystal.php';

$mf('database')::setPdo(new PDO('sqlite:'.__DIR__.'/../app.sqlite'));

$mf(function () use ($mf) {
    $mf('database')->delete('sessions', ['updated_at < ?' => time() - 7 * 86400]);

    $mf('logger')->info('Old sessions removed');
});
```

By default callbacks don't receive services as parameters: use `use ($mf)`, or enable the `cli` service (below).
See [[Migrations]], [[Queue]] (a worker) and [[Scheduler]] (tasks run by cron).

## Options and services

Enable the `cli` service before defining callbacks: options (like `--dry-run` or `--limit=10`) leave the arguments and are read with `option()`, and parameters without an argument receive services, like in routes.

`bin/report.php`:

```php
<?php

$mf = require __DIR__.'/../crystal.php';

$mf('cli')->enable();

// Usage: php bin/report.php [<title>] [--limit=<n>] [--verbose]
$mf(function ($title = 'Report', $cli = null, $validator = null) {
    $errors = $validator->check($cli->options(), ['limit' => ['integer', 'min' => 1]]);

    if (!empty($errors)) {
        fwrite(STDERR, $errors['limit'][0].PHP_EOL);
        exit(1);
    }

    echo $title.': '.$cli->option('limit', 3).' rows'.PHP_EOL;

    if ($cli->option('verbose')) {
        echo 'Options: '.json_encode($cli->options()).PHP_EOL;
    }
});
```

```bash
$ php bin/report.php
Report: 3 rows

$ php bin/report.php Sales --limit=10 --verbose
Sales: 10 rows
Options: {"limit":"10","verbose":true}
```

-   `--name` is `true`, `--name=value` is the string `value`, and a repeated option keeps the last value
-   arguments after `--`, and those starting with one dash (like `-5`), aren't options
-   `$cli->arguments()` returns the arguments without options
-   arguments come first: a parameter gets a service only when there's no argument for it, so put services after arguments, with a default (like `$cli = null`) when they follow an optional argument
-   parameters typed with a class get an instance from the [[Dependency Injection]] container
-   a required parameter with neither argument nor service throws `ArgumentCountError`: give arguments a default to print the usage instead

Callbacks defined before `enable()` receive the arguments as they are.

## Priorities

The second argument is the priority: `0` (the default) runs first, then `1`, `2`, and so on.

```php
$mf(function () { echo 'B'; }, 1);
$mf(function () { echo 'A'; });

// Output: AB
```

## Command line or website

Crystal is in command line mode when there's no requested URL (`$_SERVER['REQUEST_URI']` is empty), so a script is either a website or a command line script: routes like `$mf->get()` don't work on the command line, and a callback without a path doesn't work in the website.
Share the configuration with a file required by both, like `bootstrap.php`.
