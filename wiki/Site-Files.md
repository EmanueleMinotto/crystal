The `site` service has route callbacks for the files that describe a website to machines: a health check, `security.txt`, `robots.txt` and the XML sitemap.
Each method returns a callback for a route, so you choose the path:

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

Routes are regular expressions (see [[Routing]]): escape the dots in file names.

## Health check

`health($checks, $options)` answers `200` with `{"status":"pass"}` as `application/health+json` ([Health Check Response Format](https://datatracker.ietf.org/doc/draft-inadarei-api-health-check/)) and `Cache-Control: no-store`.
A check is a function: it passes unless it returns `false` or throws, and it can return `'pass'`, `'warn'` or `'fail'`.
The status is the worst of the checks, and a failure answers `503`, so load balancers and monitors stop sending requests:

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

-   the response has only the total status, since service names help attackers; `['details' => true]` adds each check (`"checks": {"database": [{"status": "pass"}]}`), only for endpoints that aren't public
-   keep checks fast: a slow one (like a remote API) slows every monitor request

## security.txt

`securityTxt($fields)` tells who finds a vulnerability how to report it ([RFC 9116](https://www.rfc-editor.org/rfc/rfc9116)). Serve it at `/.well-known/security.txt`.

| Field | |
| --- | --- |
| `contact` | **required**, an email address (`mailto:` is added), an `https:` or `tel:` address, or a list of them |
| `expires` | **required**, a date, timestamp or `DateTimeInterface`; renew it at least yearly, since the file shouldn't be trusted after it |
| `encryption`, `acknowledgments`, `canonical`, `policy`, `hiring`, `csaf` | addresses |
| `preferred_languages` | a list of languages, like `['en', 'it']` |

A missing `contact` or `expires`, an invalid date or a value with line breaks throws `InvalidArgumentException` when the route is defined.

## robots.txt

`robots($groups, $sitemaps)` tells crawlers what they can visit ([RFC 9309](https://www.rfc-editor.org/rfc/rfc9309)): `$groups` is keyed by user agent (`*` is every crawler), with the paths to `allow` and `disallow`.
It isn't protection, since only well-behaved crawlers follow it: use [[Authentication]] for private pages.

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
The pages can be a function, so the database is read only when the sitemap is requested:

```php
$mf->get('/sitemap\.xml', $mf('site')->sitemap(function () use ($mf) {
    $pages = [['loc' => '/', 'priority' => 1]];

    foreach ($mf('database')->select('posts', ['slug', 'updated_at']) as $post) {
        $pages[] = ['loc' => '/posts/'.rawurlencode($post['slug']), 'lastmod' => $post['updated_at']];
    }

    return $pages;
}, ['base' => 'https://example.com']));
```

-   relative addresses need the `base` option, the others must start with `http://` or `https://`
-   URL encode addresses (`rawurlencode()`); the XML is escaped for you
-   up to 50,000 pages: more throws `LengthException`, so split them in files
-   list the sitemap in `robots.txt` or send it to the search engines' consoles
