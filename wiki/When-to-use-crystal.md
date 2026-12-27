Crystal fits where installing and running a modern framework is hard or not worth it.
See [[Comparison]] for the other frameworks.

## Good fits

-   **Free and shared hosting with only FTP**: no SSH, no Composer, no CLI. Crystal is one file to upload, see [InfinityFree](#infinityfree) and [other hostings](#other-hostings).
-   **Hosting with a file (inode) limit**: one file instead of the thousands in `vendor/`.
-   **Old PHP versions**: it runs on PHP 7.0 to 8.6, useful on legacy servers.
-   **Small websites and prototypes**: landing pages, portfolios, contact forms, small blogs, admin panels, hackathons.
-   **Internal tools**: dashboards, small CRUD applications, webhook receivers.
-   **Adding routes to an existing PHP application**: `require` one file, without restructuring.
-   **Teaching**: the whole framework is one readable file, without build steps.
-   **Command line scripts**: see [[CLI Usage]].

## Not a good fit

-   **Large applications and teams**, where conventions, an ORM and a large ecosystem matter more than simplicity: use Laravel or Symfony.
-   **Heavy background processing**: the [[Queue]] and the [[Scheduler]] are simple (jobs in the database, a worker started by cron), with no long-running workers, batches of dependent jobs or monitoring, and they need cron or a command line.
-   **PSR-7/PSR-15 architectures**: use Slim or Mezzio.
-   **Streaming responses** (server-sent events, content generated while it's sent): route output is buffered, only files are streamed (see [[Request Response]]).
-   **High traffic APIs** with persistent workers (Swoole, RoadRunner, FrankenPHP worker mode): crystal is built for one process per request.

## InfinityFree

[InfinityFree](https://www.infinityfree.com/) is a free hosting with PHP and MySQL and some important limits.
These are the ones reported by its documentation and staff in October 2026, so check the current ones:

| Limit | Impact on crystal |
| --- | --- |
| No SSH, no Composer | none: upload `crystal.php` via FTP or the file manager |
| No cron jobs | the [[Scheduler]] and the [[Queue]] worker need cron: run maintenance during normal requests |
| No `mail()`, SMTP only on port 587 with STARTTLS | use the [[Mailer]] with an external SMTP provider and `tls` encryption |
| A browser check (JavaScript and cookies) blocks non-browser clients | APIs for mobile apps, webhooks, `curl` and bearer tokens don't work; JSON requests from your own pages do |
| Daily hits and inodes limits | a single file helps |
| No PHP version choice | crystal supports every version from 7.0 |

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

Keep the credentials in a `.env` file (see [[Configuration]]) and deny access to it in `.htaccess`:

```apache
<Files ".env">
    Require all denied
</Files>
```

### Services

-   **Cache**: APCu may be disabled (check `phpinfo()`): use the `filename` or `database` drivers (see [[Cache]]).
-   **Sessions and authentication**: file sessions work, so [[Authentication]] (with remember-me) and [[CSRF]] work; bearer tokens don't, because of the browser check.
-   **Mail**: use the [[Mailer]] with SMTP on port 587 and `tls`, with a provider like Gmail, Brevo or SMTP2GO.
-   **Migrations**: without a CLI, run them from a protected route and remove it afterwards:

```php
// the "admin" gate has to be defined, see Authentication
$mf->get('/migrate', $mf('middleware')->wrap(function ($migrations) {
    $migrations->load(__DIR__.'/migrations');

    echo 'Applied: ' . implode(', ', $migrations->migrate());
}, $mf('auth')->middleware('admin')));
```

-   **Scheduled tasks**: do light maintenance during normal requests (like removing expired records after a login). Don't call your site periodically from external services: InfinityFree sees it as a way around the missing cron and may suspend you.

Sources: [cron jobs disabled](https://forum.infinityfree.com/t/cron-job-feature-is-now-disabled/80495), [restrictions on PHP](https://forum.infinityfree.com/t/restrictions-on-php/110456), [browser security system](https://forum.infinityfree.com/t/browser-security-system-features-and-limitations/49353), [API access](https://forum.infinityfree.com/t/why-isnt-api-access-working-on-my-website/115198), [sending email with SMTP](https://forum.infinityfree.com/t/how-to-send-mail-from-free-infinity-hosting/68978).

## Other hostings

Crystal fits hostings without Composer or SSH, or with limited space and files.
Details are the ones reported in October 2026 by providers or their communities: check them before choosing.

| Hosting | Type | Why crystal fits | Watch out for |
| --- | --- | --- | --- |
| [Byet.host](https://byet.host/), ProFreeHost, AeonFree and other iFastNet hostings | free | same platform of InfinityFree: no SSH, FTP upload | the same browser check blocks API clients; cron and mail policies may differ |
| [AwardSpace](https://www.awardspace.com/) | free | runs on PHP 7.0 and newer, useful if the server still offers PHP 7 | PHP 8 isn't guaranteed on the free plan; 1 GB of space and one MySQL database |
| [Freehostia](https://www.freehostia.com/) (Chocolate plan) | free | `crystal.php` (about 550 KB) fits the 2 MB per-file limit and 250 MB of space | the MySQL database is limited to 10 MB |
| [Altervista](https://www.altervista.org/) | free (Italian) | no Composer needed, PHP version selectable in the control panel (up to 8.4 per the forum) | customized PHP core, SSH not advertised; check `phpinfo()` |
| Entry-level shared hostings without SSH (like the basic Aruba Linux plans) | paid | no need to upload thousands of files from `vendor/` | PHP version and extensions depend on the plan |
| NAS (like Synology Web Station) and Raspberry Pi | self-hosted | one file in the web folder, PHP from the package manager (Synology recommends 8.2 to 8.4) | enable the PHP extensions in the profile; expose it to the Internet only behind HTTPS |

000webhost, often suggested by older guides, was closed by Hostinger in 2024.

On any limited hosting, check the PHP version and extensions (`phpinfo()`), whether `mail()` and outgoing connections are allowed, the file limits, and whether non-browser requests reach your site.

Sources: [iFastNet browser check](https://forum.infinityfree.com/t/i-cant-create-apis-on-infinityfree-and-other-hostings-that-are-powered-by-ifastnet/76039), [free PHP hostings compared](https://www.websiteplanet.com/blog/best-free-php-hosting/), [Altervista PHP versions](https://forum.it.altervista.org/i-servizi-di-altervista/295339-aggiornamento-php.html), [Aruba plans](https://www.punto-informatico.it/hosting-php-migliore/), [Synology PHP 8.1 end of support](https://www.synology.com/products/status/eol-php81), [000webhost closes](https://www.hostinger.com/blog/000webhost-closes).
