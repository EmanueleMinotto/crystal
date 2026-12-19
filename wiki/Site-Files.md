The `site` service has route callbacks for the files that describe a website to the machines: a health check for the monitoring tools, `security.txt`, `robots.txt` and the XML sitemap.
Each method returns a callback to use in a route, so you choose the path:

`index.php`:

```php
<?php

$mf = require __DIR__.'/crystal.php';

$site = $mf('site');

$mf->get('/health', $site->health());
$mf->get('/robots\.txt', $site->robots(['*' => ['disallow' => ['/admin']]], ['https://example.com/sitemap.xml']));
$mf->get('/sitemap\.xml', $site->sitemap(['https://example.com/', 'https://example.com/about'], ['base' => 'https://example.com']));
$mf->get('/\.well-known/security\.txt', $site->securityTxt([
    'contact' => 'security@example.com',
    'expires' => '2027-12-31',
]));
```

Routes are regular expressions (see [[Routing]]): escape the dots of the file names.

## Health check

`health($checks, $options)` answers `{"status":"pass"}` with the `application/health+json` type ([Health Check Response Format for HTTP APIs](https://datatracker.ietf.org/doc/draft-inadarei-api-health-check/)), a `200`, and `Cache-Control: no-store`.
Each check is a function: it passes when it returns `true` or anything but `false`, it fails when it returns `false` or throws an exception, and it can return `'pass'`, `'warn'` or `'fail'`.
The status is the worst of the checks, and a failure answers `503` so load balancers and uptime monitors stop sending requests to the server:

```php
$mf->get('/health', $mf('site')->health([
    'database' => function () use ($mf) {
        return (bool) $mf('database')::pdo()->query('SELECT 1');
    },
    'storage' => function () {
        return is_writable(__DIR__.'/storage') ? 'pass' : 'fail';
    },
    'disk' => function () {
        return disk_free_space(__DIR__) > 100 * 1024 * 1024 ? 'pass' : 'warn';
    },
]));
```

-   the response has only the total status: the names of the services are information for who attacks them. With `['details' => true]` it has the status of each check as well (`"checks": {"database": [{"status": "pass"}]}`); do it only for monitoring endpoints that aren't public
-   a check doing something slow (a remote API) slows every request of the monitor: keep them fast

## security.txt

`securityTxt($fields)` is the file where who finds a vulnerability learns how to report it ([RFC 9116](https://www.rfc-editor.org/rfc/rfc9116)). Serve it at `/.well-known/security.txt`.

| Field | |
| --- | --- |
| `contact` | **required**, an email address (`mailto:` is added), an `https:` or `tel:` address, or a list of them |
| `expires` | **required**, a date, timestamp or `DateTimeInterface`: after it the file shouldn't be trusted, so renew it at least every year |
| `encryption`, `acknowledgments`, `canonical`, `policy`, `hiring`, `csaf` | addresses |
| `preferred_languages` | a list of languages, like `['en', 'it']` |

A missing `contact` or `expires`, an invalid date or a value with line breaks throw an `InvalidArgumentException` when the route is defined.

## robots.txt

`robots($groups, $sitemaps)` tells the crawlers what they can visit ([RFC 9309](https://www.rfc-editor.org/rfc/rfc9309)): `$groups` has the user agent as key (`*` is every crawler) and the paths to `allow` and `disallow`.
It isn't a protection, only well-behaved crawlers follow it: use [[Authentication]] for private pages.

```php
$site->robots([
    '*' => ['disallow' => ['/admin', '/search']],
    'GPTBot' => ['disallow' => ['/']],
], ['https://example.com/sitemap.xml']);
```

Without arguments everything is allowed.

## Sitemap

`sitemap($pages, $options)` lists the pages for the search engines ([sitemaps.org](https://www.sitemaps.org/protocol.html)).
A page is an address or an array with `loc` and the optional `lastmod` (a date, timestamp or `DateTimeInterface`), `changefreq` (`always`, `hourly`, `daily`, `weekly`, `monthly`, `yearly`, `never`) and `priority` (from `0` to `1`).
The pages can be a function, so they're read from the database only when the sitemap is requested:

```php
$mf->get('/sitemap\.xml', $mf('site')->sitemap(function () use ($mf) {
    $pages = [['loc' => '/', 'priority' => 1]];

    foreach ($mf('database')->select('posts', ['slug', 'updated_at']) as $post) {
        $pages[] = ['loc' => '/posts/'.rawurlencode($post['slug']), 'lastmod' => $post['updated_at']];
    }

    return $pages;
}, ['base' => 'https://example.com']));
```

-   relative addresses need the `base` option, the other ones must start with `http://` or `https://`
-   the addresses must be URL encoded (`rawurlencode()`), the XML is escaped for you
-   a sitemap has up to 50,000 pages: more throw a `LengthException`, split them in more files
-   put the sitemap in the `robots.txt` or send it to the search engines' consoles
