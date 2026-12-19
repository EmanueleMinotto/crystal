--TEST--
Wiki: the routes of the Site Files page
--FILE--
<?php

require __DIR__.'/helpers.php';

$app = docs_app('Site-Files');

foreach (['/health', '/robots.txt', '/sitemap.xml', '/.well-known/security.txt'] as $path) {
    $response = docs_request($app, 'GET', $path);
    echo $response['status'], ' ', $path, "\n", preg_replace('/Expires: .*/', 'Expires: <date>', $response['body']), "\n";
}

?>
--EXPECT--
200 /health
{"status":"pass"}
200 /robots.txt
User-agent: *
Disallow: /admin

Sitemap: https://example.com/sitemap.xml

200 /sitemap.xml
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url>
    <loc>https://example.com/</loc>
  </url>
  <url>
    <loc>https://example.com/about</loc>
  </url>
</urlset>

200 /.well-known/security.txt
Contact: mailto:security@example.com
Expires: <date>

