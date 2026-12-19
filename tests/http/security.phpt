--TEST--
HTTP middlewares: security headers
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    $http = $mf('http');

    $run = function ($middleware, $setup = null) use ($mf) {
        return $middleware($mf('request'), function () use ($mf, $setup) {
            $response = $mf('response')->setBody('Hello');

            return is_null($setup) ? $response : $setup($response);
        });
    };

    $show = function ($response) {
        $headers = $response->headers();
        ksort($headers);

        foreach ($headers as $name => $value) {
            echo $name, ': ', $value, "\n";
        }
    };

    // defaults, HSTS only on HTTPS
    $show($run($http->security()));
    echo "--\n";

    $_SERVER['HTTPS'] = 'on';
    $show($run($http->security()));
    echo "--\n";
    $show($run($http->security(['subdomains' => true, 'preload' => true, 'hsts' => 31536000, 'frame' => 'DENY'])));
    echo "--\n";

    // headers can be disabled, the callback decides
    $show($run($http->security(['hsts' => false, 'nosniff' => false, 'referrer' => false, 'frame' => false])));
    echo "--\n";
    $show($run($http->security(), function ($response) {
        return $response->setHeader('X-Frame-Options', 'DENY');
    }));
    echo "--\n";

    // content security policy with a nonce, permissions policy, cross-origin policies
    $request = $mf('request');
    $response = $http->security([
        'csp' => ['default-src' => ["'self'"], 'script-src' => ["'self'", '{nonce}'], 'upgrade-insecure-requests' => []],
        'permissions' => ['camera' => [], 'geolocation' => ['self', 'https://maps.example.com']],
        'coop' => 'same-origin',
        'corp' => 'same-site',
        'hsts' => false,
    ])($request, function () use ($mf) {
        return $mf('response')->setBody('Hello');
    });

    $nonce = $request->attribute('csp_nonce');
    var_dump(strlen(base64_decode($nonce)));
    var_dump(str_replace($nonce, 'NONCE', $response->header('Content-Security-Policy')));
    echo $response->header('Permissions-Policy'), "\n";
    echo $response->header('Cross-Origin-Opener-Policy'), ' ', $response->header('Cross-Origin-Resource-Policy'), "\n";

    // a policy as a string, in report only mode
    $response = $run($http->security(['csp' => "default-src 'none'", 'csp_report_only' => true, 'hsts' => false]));
    var_dump($response->header('Content-Security-Policy'), $response->header('Content-Security-Policy-Report-Only'));

    // Fetch Metadata: cross-site requests aren't navigations
    $fetch = $http->security(['fetch_metadata' => true]);
    $try = function ($site, $mode = '', $dest = '', $method = 'GET') use ($mf, $run, $fetch) {
        $_SERVER['REQUEST_METHOD'] = $method;
        unset($_SERVER['HTTP_SEC_FETCH_SITE'], $_SERVER['HTTP_SEC_FETCH_MODE'], $_SERVER['HTTP_SEC_FETCH_DEST']);

        if ('' !== $site) {
            $_SERVER['HTTP_SEC_FETCH_SITE'] = $site;
        }
        if ('' !== $mode) {
            $_SERVER['HTTP_SEC_FETCH_MODE'] = $mode;
        }
        if ('' !== $dest) {
            $_SERVER['HTTP_SEC_FETCH_DEST'] = $dest;
        }

        return $run($fetch)->status();
    };

    echo $try(''), ' ', $try('same-origin'), ' ', $try('same-site', 'cors'), ' ', $try('none', 'navigate'), "\n";
    echo $try('cross-site', 'navigate', 'document'), ' ', $try('cross-site', 'cors'), ' ', $try('cross-site', 'navigate', 'object'), ' ', $try('cross-site', 'navigate', 'document', 'POST'), "\n";
});

?>
--EXPECT--
Referrer-Policy: strict-origin-when-cross-origin
X-Content-Type-Options: nosniff
X-Frame-Options: SAMEORIGIN
--
Referrer-Policy: strict-origin-when-cross-origin
Strict-Transport-Security: max-age=15552000
X-Content-Type-Options: nosniff
X-Frame-Options: SAMEORIGIN
--
Referrer-Policy: strict-origin-when-cross-origin
Strict-Transport-Security: max-age=31536000; includeSubDomains; preload
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
--
--
Referrer-Policy: strict-origin-when-cross-origin
Strict-Transport-Security: max-age=15552000
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
--
int(16)
string(78) "default-src 'self'; script-src 'self' 'nonce-NONCE'; upgrade-insecure-requests"
camera=(), geolocation=(self "https://maps.example.com")
same-origin same-site
NULL
string(18) "default-src 'none'"
200 200 200 200
200 403 403 403
