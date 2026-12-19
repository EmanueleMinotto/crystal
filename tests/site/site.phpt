--TEST--
Site files: health check, security.txt, robots.txt and sitemap
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$site = $mf('site');

$show = function ($response) {
    echo $response->status(), ' ', $response->header('Content-Type'), ' ', $response->header('Cache-Control') ?? '-', "\n", $response->body(), "\n";
};

// health check
$show($site->health()());
$show($site->health(['database' => function () { return true; }, 'cache' => function () { }])());
$show($site->health(['database' => function () { return true; }, 'queue' => function () { return 'warn'; }], ['details' => true])());
$show($site->health([
    'database' => function () { throw new RuntimeException('password=secret'); },
    'queue' => function () { return 'WARN'; },
    'cache' => function () { return false; },
    'mail' => function () { return 'unknown'; },
], ['details' => true])());
$show($site->health(['database' => function () { return false; }])());

// security.txt
$show($site->securityTxt([
    'contact' => ['security@example.com', 'https://example.com/report', 'tel:+1-201-555-0123'],
    'expires' => '2027-12-31 23:59:59 UTC',
    'encryption' => 'https://example.com/pgp-key.txt',
    'preferred_languages' => ['en', 'it'],
    'canonical' => 'https://example.com/.well-known/security.txt',
    'policy' => 'https://example.com/policy',
    'hiring' => 'https://example.com/jobs',
    'acknowledgments' => 'https://example.com/hall-of-fame',
    'csaf' => 'https://example.com/.well-known/csaf/provider-metadata.json',
])());
$show($site->securityTxt(['contact' => 'me@example.com', 'expires' => new DateTimeImmutable('@1893455999')])());

foreach ([
    [],
    ['contact' => 'a@example.com'],
    ['contact' => 'a@example.com', 'expires' => 'not a date'],
    ['contact' => "a@example.com\nExpires: never", 'expires' => '2027-01-01'],
] as $fields) {
    try {
        $site->securityTxt($fields);
    } catch (InvalidArgumentException $e) {
        echo get_class($e), "\n";
    }
}

// robots.txt
$show($site->robots()());
$show($site->robots([
    '*' => ['allow' => ['/'], 'disallow' => ['/admin', '/private/']],
    'GPTBot' => ['disallow' => ['/']],
    'Googlebot' => ['allow' => ['/public']],
    'Bingbot' => [],
], ['https://example.com/sitemap.xml'])());

try {
    $site->robots(['*' => ['disallow' => ["/a\nSitemap: x"]]]);
} catch (InvalidArgumentException $e) {
    echo get_class($e), "\n";
}

// sitemap
$show($site->sitemap([
    'https://example.com/',
    ['loc' => '/blog?a=1&b="2"', 'lastmod' => 1700000000, 'changefreq' => 'daily', 'priority' => 0.8],
    ['loc' => 'https://example.com/about', 'lastmod' => new DateTime('2023-11-14 22:13:20 UTC'), 'priority' => '1'],
    ['loc' => 'blog/ünï', 'lastmod' => '2023-11-14 00:00:00 UTC'],
], ['base' => 'https://example.com/'])());
$show($site->sitemap(function () { return new ArrayIterator(['https://example.com/a']); })());

foreach ([
    [['/relative'], []],
    [[['loc' => 'https://example.com', 'changefreq' => 'sometimes']], []],
    [[['loc' => 'https://example.com', 'priority' => 2]], []],
    [[['loc' => 'https://example.com', 'lastmod' => 'never']], []],
    [array_fill(0, 50001, 'https://example.com'), []],
] as $case) {
    try {
        $site->sitemap($case[0], $case[1])();
    } catch (InvalidArgumentException $e) {
        echo get_class($e), "\n";
    } catch (LengthException $e) {
        echo get_class($e), "\n";
    }
}
echo strlen($site->sitemap(array_fill(0, 50000, 'https://example.com'))()->body()) > 0 ? "50000 ok\n" : "ko\n";

?>
--EXPECT--
200 application/health+json no-store
{"status":"pass"}
200 application/health+json no-store
{"status":"pass"}
200 application/health+json no-store
{"status":"warn","checks":{"database":[{"status":"pass"}],"queue":[{"status":"warn"}]}}
503 application/health+json no-store
{"status":"fail","checks":{"database":[{"status":"fail"}],"queue":[{"status":"warn"}],"cache":[{"status":"fail"}],"mail":[{"status":"pass"}]}}
503 application/health+json no-store
{"status":"fail"}
200 text/plain; charset=utf-8 -
Contact: mailto:security@example.com
Contact: https://example.com/report
Contact: tel:+1-201-555-0123
Expires: 2027-12-31T23:59:59Z
Encryption: https://example.com/pgp-key.txt
Acknowledgments: https://example.com/hall-of-fame
Preferred-Languages: en, it
Canonical: https://example.com/.well-known/security.txt
Policy: https://example.com/policy
Hiring: https://example.com/jobs
CSAF: https://example.com/.well-known/csaf/provider-metadata.json

200 text/plain; charset=utf-8 -
Contact: mailto:me@example.com
Expires: 2029-12-31T23:59:59Z

InvalidArgumentException
InvalidArgumentException
InvalidArgumentException
InvalidArgumentException
200 text/plain; charset=utf-8 -
User-agent: *
Disallow:

200 text/plain; charset=utf-8 -
User-agent: *
Allow: /
Disallow: /admin
Disallow: /private/

User-agent: GPTBot
Disallow: /

User-agent: Googlebot
Allow: /public

User-agent: Bingbot
Disallow:

Sitemap: https://example.com/sitemap.xml

InvalidArgumentException
200 application/xml; charset=utf-8 -
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url>
    <loc>https://example.com/</loc>
  </url>
  <url>
    <loc>https://example.com/blog?a=1&amp;b=&quot;2&quot;</loc>
    <lastmod>2023-11-14T22:13:20Z</lastmod>
    <changefreq>daily</changefreq>
    <priority>0.8</priority>
  </url>
  <url>
    <loc>https://example.com/about</loc>
    <lastmod>2023-11-14T22:13:20Z</lastmod>
    <priority>1.0</priority>
  </url>
  <url>
    <loc>https://example.com/blog/ünï</loc>
    <lastmod>2023-11-14T00:00:00Z</lastmod>
  </url>
</urlset>

200 application/xml; charset=utf-8 -
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url>
    <loc>https://example.com/a</loc>
  </url>
</urlset>

InvalidArgumentException
InvalidArgumentException
InvalidArgumentException
InvalidArgumentException
LengthException
50000 ok
