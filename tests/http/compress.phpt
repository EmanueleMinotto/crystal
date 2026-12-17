--TEST--
HTTP middlewares: compress
--SKIPIF--
<?php if (!function_exists('gzencode')) die('skip zlib is required'); ?>
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    $compress = $mf('http')->compress(100);
    $body = str_repeat('Hello World! ', 50);

    $run = function ($accept, $setup = null) use ($mf, $compress, $body) {
        $_SERVER['HTTP_ACCEPT_ENCODING'] = $accept;

        $response = $compress($mf('request'), function () use ($mf, $body, $setup) {
            $response = $mf('response')->setBody($body);

            return is_null($setup) ? $response : $setup($response);
        });

        $encoding = $response->header('Content-Encoding');
        $decoded = 'gzip' === $encoding ? gzdecode($response->body()) === $body : $response->body() === $body;

        return ($encoding ?: 'plain').' '.($decoded ? 'same' : 'different').' vary='.$response->header('Vary').' smaller='.var_export(strlen($response->body()) < strlen($body), true);
    };

    echo $run('gzip, deflate, br'), "\n";
    echo $run('x-gzip'), "\n";
    echo $run('deflate, gzip;level=1;q=0.8'), "\n";
    echo $run('gzip; q = 0.0'), "\n";
    echo $run('deflate, GZIP;q=0.5'), "\n";
    echo $run('gzip;q=0'), "\n";
    echo $run('deflate'), "\n";
    echo $run(''), "\n";

    // the Vary header is kept
    echo $run('gzip', function ($response) {
        return $response->setHeader('Vary', 'Cookie');
    }), "\n";
    echo $run('gzip', function ($response) {
        return $response->setHeader('Vary', 'accept-encoding');
    }), "\n";

    // not compressed: already encoded, images, no content, errors without body
    echo $run('gzip', function ($response) {
        return $response->setHeader('Content-Encoding', 'br');
    }), "\n";
    echo $run('gzip', function ($response) {
        return $response->setHeader('Content-Type', 'image/png');
    }), "\n";
    echo $run('gzip', function ($response) {
        return $response->setStatus(204);
    }), "\n";

    // compressed: JSON, XML, any suffix, a charset
    foreach (['application/json', 'text/html; charset=utf-8', 'application/vnd.api+json', 'image/svg+xml'] as $type) {
        echo $type, ': ', $run('gzip', function ($response) use ($type) {
            return $response->setHeader('Content-Type', $type);
        }), "\n";
    }

    // a response without a type is compressed too, a status below 200 and the 304 aren't
    echo $run('gzip', function ($response) {
        return $response->removeHeader('Content-Type');
    }), "\n";
    echo $run('gzip', function ($response) {
        return $response->setStatus(304);
    }), "\n";

    // small bodies and the content length
    $_SERVER['HTTP_ACCEPT_ENCODING'] = 'gzip';
    $response = $compress($mf('request'), function () use ($mf) {
        return $mf('response')->setBody('small');
    });
    var_dump($response->header('Content-Encoding'));

    $response = $compress($mf('request'), function () use ($mf, $body) {
        return $mf('response')->setBody($body)->setHeader('Content-Length', (string) strlen($body));
    });
    var_dump($response->header('Content-Length'));
});

?>
--EXPECT--
gzip same vary=Accept-Encoding smaller=true
gzip same vary=Accept-Encoding smaller=true
gzip same vary=Accept-Encoding smaller=true
plain same vary=Accept-Encoding smaller=false
gzip same vary=Accept-Encoding smaller=true
plain same vary=Accept-Encoding smaller=false
plain same vary=Accept-Encoding smaller=false
plain same vary=Accept-Encoding smaller=false
gzip same vary=Cookie, Accept-Encoding smaller=true
gzip same vary=accept-encoding smaller=true
br same vary=Accept-Encoding smaller=false
plain same vary=Accept-Encoding smaller=false
plain same vary=Accept-Encoding smaller=false
application/json: gzip same vary=Accept-Encoding smaller=true
text/html; charset=utf-8: gzip same vary=Accept-Encoding smaller=true
application/vnd.api+json: gzip same vary=Accept-Encoding smaller=true
image/svg+xml: gzip same vary=Accept-Encoding smaller=true
gzip same vary=Accept-Encoding smaller=true
plain same vary=Accept-Encoding smaller=false
NULL
NULL
