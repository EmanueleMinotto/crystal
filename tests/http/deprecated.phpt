--TEST--
HTTP middlewares: deprecated routes
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$http = $mf('http');
$calls = 0;

$run = function ($middleware, $setup = null) use ($mf, &$calls) {
    $response = $middleware($mf('request'), function () use ($mf, &$calls, $setup) {
        ++$calls;
        $response = $mf('response')->setBody('Hello');

        return is_null($setup) ? $response : $setup($response);
    });

    foreach (['Deprecation', 'Sunset', 'Link'] as $name) {
        echo $name, ': ', $response->header($name) ?? '-', "\n";
    }
    echo $response->status(), ' calls=', $calls, "\n";
};

// the date of the deprecation: now by default
$before = time();
$response = $http->deprecated()($mf('request'), function () use ($mf) {
    return $mf('response');
});
echo var_export(preg_match('/^@(\d+)$/', $response->header('Deprecation', ''), $m) && $m[1] >= $before && $m[1] <= time(), true), ' ', var_export(is_null($response->header('Sunset')), true), "\n";

// dates: timestamps, strings, objects
$run($http->deprecated(['since' => 1700000000, 'sunset' => '2027-01-31 12:00:00 UTC']));
$run($http->deprecated(['since' => new DateTimeImmutable('2023-11-14 22:13:20 UTC'), 'sunset' => new DateTime('@1800000000')]));

// the links
$run($http->deprecated([
    'since' => 1700000000,
    'sunset' => 1800000000,
    'link' => 'https://example.com/docs/v1-sunset',
    'successor' => 'https://example.com/api/v2/users',
]));
$run($http->deprecated(['since' => 1700000000, 'link' => 'https://example.com/docs']));
$run($http->deprecated(['since' => 1700000000, 'link' => 'https://example.com/>"', 'successor' => "https://example.com/\r\nX: 1"]));

// the links of the callback are kept
$run($http->deprecated(['since' => 1700000000, 'successor' => '/api/v2']), function ($response) {
    return $response->setHeader('Link', '</users?page=2>; rel="next"');
});

// gone: after the sunset date only, the route isn't invoked
$calls = 0;
$run($http->deprecated(['since' => 1700000000, 'sunset' => 4102444800, 'gone' => true]));
$run($http->deprecated(['since' => 1700000000, 'sunset' => 1700000000, 'gone' => true]));
$run($http->deprecated(['since' => 1700000000, 'sunset' => 1700000000]));

// invalid dates
foreach ([['since' => 'not a date'], ['sunset' => []], ['since' => -5]] as $options) {
    try {
        $http->deprecated($options);
    } catch (InvalidArgumentException $e) {
        echo 'invalid', "\n";
    }
}

?>
--EXPECT--
true true
Deprecation: @1700000000
Sunset: Sun, 31 Jan 2027 12:00:00 GMT
Link: -
200 calls=1
Deprecation: @1700000000
Sunset: Fri, 15 Jan 2027 08:00:00 GMT
Link: -
200 calls=2
Deprecation: @1700000000
Sunset: Fri, 15 Jan 2027 08:00:00 GMT
Link: <https://example.com/docs/v1-sunset>; rel="deprecation", <https://example.com/api/v2/users>; rel="successor-version", <https://example.com/docs/v1-sunset>; rel="sunset"
200 calls=3
Deprecation: @1700000000
Sunset: -
Link: <https://example.com/docs>; rel="deprecation"
200 calls=4
Deprecation: @1700000000
Sunset: -
Link: -
200 calls=5
Deprecation: @1700000000
Sunset: -
Link: </users?page=2>; rel="next", </api/v2>; rel="successor-version"
200 calls=6
Deprecation: @1700000000
Sunset: Fri, 01 Jan 2100 00:00:00 GMT
Link: -
200 calls=1
Deprecation: @1700000000
Sunset: Tue, 14 Nov 2023 22:13:20 GMT
Link: -
410 calls=1
Deprecation: @1700000000
Sunset: Tue, 14 Nov 2023 22:13:20 GMT
Link: -
200 calls=2
invalid
invalid
invalid
