Crystal fits where installing and running a modern framework is hard or not worth it.
See [[Comparison]] for how it compares with the other frameworks.

## Good fits

-   **Free and shared hosting with only FTP**: no SSH, no Composer, no CLI. Crystal is one file to upload, see [InfinityFree](#infinityfree) and the [other hostings](#other-hostings) below.
-   **Hosting with a file (inode) limit**: one file instead of the thousands installed in `vendor/` by full-stack frameworks.
-   **Old PHP versions**: it runs on PHP 7.0 to 8.6, useful on legacy servers that can't be upgraded yet.
-   **Small websites and prototypes**: landing pages, portfolios, contact forms, small blogs, admin panels, hackathons.
-   **Internal tools**: dashboards, small CRUD applications, webhooks receivers on a server you control.
-   **Adding routes to an existing PHP application**: `require` one file in a legacy project, without restructuring it.
-   **Teaching**: the whole framework can be read in a single file, without build steps.
-   **Command line scripts**: callbacks can run in CLI mode (see [[CLI Usage]]).

## Not a good fit

-   **Large applications and teams**, where conventions, an ORM and a large ecosystem matter more than simplicity: use Laravel or Symfony.
-   **Heavy background processing**: the [[Queue]] and the [[Scheduler]] are simple (jobs in the database, a worker started by cron), without long-running workers, priorities or monitoring. They need cron or a command line: without them nothing runs in the background.
-   **PSR-7/PSR-15 based architectures**: use Slim or Mezzio.
-   **Streaming responses** (large downloads, server-sent events): route output is buffered.
-   **High traffic APIs** needing persistent workers (Swoole, RoadRunner, FrankenPHP worker mode): crystal is designed for the classic one-process-per-request model.

## InfinityFree

[InfinityFree](https://www.infinityfree.com/) is a free hosting with PHP and MySQL, and some important limits.
These are the ones reported by its documentation and staff in October 2026, check the current ones before relying on them:

| Limit | Impact on crystal |
| --- | --- |
| No SSH, no Composer | none: upload `crystal.php` via FTP or the file manager |
| No cron jobs, scripts can be started only by browser requests | the [[Scheduler]] and the [[Queue]] worker need cron: run maintenance during normal requests |
| `mail()` isn't available, outgoing SMTP only on port 587 with STARTTLS | use the [[Mailer]] with an external SMTP provider and `tls` encryption |
| A browser check (JavaScript and cookies) blocks non-browser clients | APIs for mobile apps, webhooks, `curl` and bearer tokens don't work; JSON requests from your own pages do |
| Daily hits and inodes limits | a single file helps with the inodes |
| No PHP version choice | crystal supports every PHP version from 7.0 |

### Setup

Upload these files to the `htdocs` directory:

```
htdocs/
├── .htaccess
├── crystal.php
└── index.php
```

`.htaccess`, to send every request to `index.php` (see [[Webserver Configuration]]):

```apache
<IfModule mod_rewrite.c>
    Options -MultiViews
    RewriteEngine On
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [QSA,L]
</IfModule>
```

`index.php`:

```php
<?php

$mf = require __DIR__.'/crystal.php';

// error pages without details: never enable the debug mode on a public site
$mf('errors')->enable(false);

// MySQL credentials and host are shown in the control panel, the host isn't "localhost"
$mf('database')::setPdo(new PDO(
    'mysql:host=YOUR_MYSQL_HOST;dbname=YOUR_DATABASE;charset=utf8mb4',
    'YOUR_USERNAME',
    'YOUR_PASSWORD'
));

$mf->get('/', function () {
    echo 'Hello from InfinityFree!';
});
```

Keep the credentials out of the code with a `.env` file and the [[Configuration]] service, and deny access to it in `.htaccess`:

```apache
<Files ".env">
    Require all denied
</Files>
```

### Services

-   **Cache**: APCu may not be enabled (check `phpinfo()`), use the `filename` or `database` drivers (see [[Cache]]).
-   **Sessions and authentication**: native file sessions work, so [[Authentication]] (with remember-me) and [[CSRF]] work as usual. Bearer tokens don't, because of the browser check.
-   **Mail**: configure the [[Mailer]] with SMTP, port 587 and `tls` encryption, using a provider like Gmail, Brevo or SMTP2GO.
-   **Migrations**: there's no CLI, run them from a protected route and remove it afterwards:

```php
// the "admin" gate has to be defined, see Authentication
$mf->get('/migrate', $mf('middleware')->wrap(function ($migrations) {
    $migrations->load(__DIR__.'/migrations');

    echo 'Applied: ' . implode(', ', $migrations->migrate());
}, $mf('auth')->middleware('admin')));
```

-   **Scheduled tasks**: do light maintenance during normal requests (e.g. removing expired records after a login). Don't use external services to call your site periodically: InfinityFree considers it a way to bypass the missing cron jobs, and it can lead to a suspension.

### Sources

-   [Cron jobs disabled](https://forum.infinityfree.com/t/cron-job-feature-is-now-disabled/80495) and [restrictions on PHP](https://forum.infinityfree.com/t/restrictions-on-php/110456)
-   [Browser security system](https://forum.infinityfree.com/t/browser-security-system-features-and-limitations/49353) and [API access](https://forum.infinityfree.com/t/why-isnt-api-access-working-on-my-website/115198)
-   [Sending email with SMTP](https://forum.infinityfree.com/t/how-to-send-mail-from-free-infinity-hosting/68978)

## Other hostings

Crystal fits the hostings where Composer and SSH aren't available, or where the space and the files are limited.
Details below are the ones reported in October 2026 by the providers or by their communities, check them before choosing one.

| Hosting | Type | Why crystal fits | Watch out for |
| --- | --- | --- | --- |
| [Byet.host](https://byet.host/), ProFreeHost, AeonFree and the other iFastNet free hostings | free | same platform of InfinityFree: no SSH, FTP upload | the same browser check of InfinityFree blocks API clients, so the [InfinityFree](#infinityfree) notes apply; cron and mail policies may differ |
| [AwardSpace](https://www.awardspace.com/) | free | crystal runs on PHP 7.0 and newer, useful if the server still offers PHP 7 | PHP 8 isn't guaranteed on the free plan, PHP 5 isn't supported by crystal; 1 GB of space and one MySQL database |
| [Freehostia](https://www.freehostia.com/) (Chocolate plan) | free | `crystal.php` (about 470 KB) fits the 2 MB per-file limit and the 250 MB of space | the MySQL database is limited to 10 MB |
| [Altervista](https://www.altervista.org/) | free (Italian) | no Composer needed, the PHP version can be selected in the control panel (up to PHP 8.4 according to the forum) | the PHP core is customized by Altervista and SSH isn't advertised; check `phpinfo()` |
| Entry-level shared hostings without SSH (like the basic Aruba Linux plans, where SSH is listed only in the advanced ones) | paid | no need to run Composer locally and upload thousands of files from `vendor/` | the PHP version and the extensions depend on the plan |
| NAS (like Synology Web Station) and Raspberry Pi | self-hosted | one file in the web folder, PHP from the package manager (Synology recommends PHP 8.2 to 8.4) | the PHP extensions have to be enabled in the PHP profile; expose it to the Internet only behind HTTPS |

000webhost, often suggested by older guides, was closed by Hostinger in 2024.

On any limited hosting check the PHP version and the available extensions (`phpinfo()`), whether `mail()` and outgoing connections are allowed, the files limits and whether the requests of non-browser clients reach your site.

### Sources

-   [Byet.host](https://byet.host/) and [the iFastNet browser check](https://forum.infinityfree.com/t/i-cant-create-apis-on-infinityfree-and-other-hostings-that-are-powered-by-ifastnet/76039)
-   [Free PHP hosting providers compared](https://www.websiteplanet.com/blog/best-free-php-hosting/) (AwardSpace, Freehostia)
-   [Altervista PHP versions](https://forum.it.altervista.org/i-servizi-di-altervista/295339-aggiornamento-php.html)
-   [Aruba hosting plans](https://www.punto-informatico.it/hosting-php-migliore/)
-   [Synology: end of PHP 8.1 support](https://www.synology.com/products/status/eol-php81)
-   [000webhost closes](https://www.hostinger.com/blog/000webhost-closes)
