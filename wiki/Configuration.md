The `config` service stores the application configuration and loads environment variables from `.env` files.

```php
$config = $mf('config');
```

## Configuration

Load configuration from arrays or files: `.php` (returning an array), `.json` and `.ini` (sections become nested arrays, values are typed).
Each call merges recursively into the loaded values: associative arrays merge key by key, lists and scalars are replaced.

```php
// config/app.php
return [
    'app' => ['name' => 'crystal', 'debug' => false],
    'database' => ['dsn' => getenv('DATABASE_DSN')],
];
```

```php
$config->load(__DIR__.'/config/app.php');
$config->load(__DIR__.'/config/local.json'); // overrides only the keys it defines
$config->load(['app' => ['debug' => true]]);
```

Read values with the dot notation:

```php
$config->get('app.name');                  // "crystal"
$config->get('database.port', 3306);       // 3306, the default value
$config->has('app.debug');                 // true
$config->set('cache.ttl', 3600);           // intermediate levels are created
$config->all();                            // every value as an array
```

## Environment variables

`loadEnv()` reads a `.env` file and exposes the variables through `getenv()`, `$_ENV` and `$_SERVER`.
Variables already defined (for example by the webserver) are **not** replaced, unless the second argument is `true`.

```
# .env
APP_ENV=dev
APP_DEBUG=true
export DATABASE_DSN="sqlite:${APP_ENV}.sqlite"
GREETING='Hello ${NAME}'   # single quotes: literal value
MOTD="first line
second line\tand a tab"
```

```php
$config->loadEnv(__DIR__.'/.env');        // keep variables already defined
$config->loadEnv(__DIR__.'/.env', true);  // replace them
```

Supported syntax:

-   blank lines and lines starting with `#` are ignored
-   an optional `export ` prefix
-   inline comments in unquoted values, when preceded by a space (`A=b#c` is `b#c`)
-   single quoted values are taken literally
-   double quoted values support `\n`, `\r`, `\t`, `\"`, `\\`, `\$` and can span multiple lines
-   `${NAME}` references are replaced in unquoted and double quoted values (undefined variables become an empty string)

`env()` reads a variable converting `true`, `false`, `null` and `empty` (also wrapped in parentheses, e.g. `(true)`):

```php
$config->env('APP_DEBUG');            // true
$config->env('APP_SECRET', 'secret'); // "secret" when not defined
```

## Using both

Load the environment first, then the files that use it. Routes receive the service as `$config`:

```php
$config = $mf('config');

$config->loadEnv(__DIR__.'/.env');
$config->load(__DIR__.'/config/app.php');

$mf->get('/', function ($config) {
    echo $config->get('app.name');
});
```

### Environments

One file for common values, and one per environment overriding some of them:

```
config/
├── app.php      # every environment
├── dev.php      # APP_ENV=dev
└── prod.php     # APP_ENV=prod
```

```php
$config = $mf('config');

$config->loadEnv(__DIR__.'/.env');
$config->load(__DIR__.'/config/app.php');

$environment = $config->env('APP_ENV', 'prod');

if (is_file(__DIR__.'/config/'.$environment.'.php')) {
    $config->load(__DIR__.'/config/'.$environment.'.php');
}

$mf('errors')->enable((bool) $config->get('app.debug', false));
$mf('database')::setPdo(new PDO($config->get('database.dsn'), $config->get('database.user'), $config->get('database.password')));
```

Never publish the `.env` file: keep it outside the public directory, or deny access to it (see [[When to use crystal]] for Apache).
