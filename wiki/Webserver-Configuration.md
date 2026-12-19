Every request that isn't an existing file must reach `index.php`.

## Apache

Enable `mod_rewrite` and use this `.htaccess`:

```apache
<IfModule mod_rewrite.c>
    Options -MultiViews

    RewriteEngine On
    #RewriteBase /path/to/app
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [QSA,L]
</IfModule>
```

If the site isn't at the webroot, uncomment `RewriteBase` and set the path of your directory.

With Apache 2.2.16 or newer, `FallbackResource` is shorter (adjust the path in the same way):

```apache
FallbackResource index.php
```

## nginx

The minimum configuration:

```nginx
server {
    server_name domain.tld www.domain.tld;
    root /var/www/project;

    location / {
        # serve the file, or fall back to index.php
        try_files $uri /index.php$is_args$args;
    }

    location ~ ^/index\.php(/|$) {
        fastcgi_pass   unix:/run/php/php-fpm.sock; # Ubuntu; CentOS: unix:/var/run/php-fpm/www.sock
        fastcgi_split_path_info ^(.+\.php)(/.*)$;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_param HTTPS off;
    }

    # 404 for every other PHP file
    location ~ \.php$ {
        return 404;
    }

    error_log /var/log/nginx/project_error.log;
    access_log /var/log/nginx/project_access.log;
}
```

## IIS

Use this `web.config`:

```xml
<?xml version="1.0"?>
<configuration>
    <system.webServer>
        <defaultDocument>
            <files>
                <clear />
                <add value="index.php" />
            </files>
        </defaultDocument>
        <rewrite>
            <rules>
                <rule name="Crystal Front Controller" stopProcessing="true">
                    <match url="^(.*)$" ignoreCase="false" />
                    <conditions logicalGrouping="MatchAll">
                        <add input="{REQUEST_FILENAME}" matchType="IsFile" ignoreCase="false" negate="true" />
                    </conditions>
                    <action type="Rewrite" url="index.php" appendQueryString="true" />
                </rule>
            </rules>
        </rewrite>
    </system.webServer>
</configuration>
```

## Lighttpd

A starting point:

```lighttpd
server.document-root = "/path/to/app"

url.rewrite-once = (
    # static files
    "^/assets/.+" => "$0",
    "^/favicon\.ico$" => "$0",

    "^(/[^\?]*)(\?.*)?" => "/index.php$1$2"
)
```

## PHP built-in webserver

For development only, never in production, and with no configuration. From the directory of `index.php`:

```bash
$ php -S localhost:8080 index.php
```

The application runs at `http://localhost:8080`.
With `index.php` as router script every request reaches it, CSS and images included: to serve existing files directly, add this at the top of `index.php`:

```php
// built-in webserver: existing files are served as they are
if ('cli-server' === PHP_SAPI && is_file(__DIR__.parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}
```

With `index.php` in a subdirectory like `web/`, set the document root with `-t`:

```bash
$ php -S localhost:8080 -t web web/index.php
```
