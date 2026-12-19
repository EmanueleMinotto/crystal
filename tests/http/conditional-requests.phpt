--TEST--
Conditional requests: Last-Modified, If-Modified-Since and the preconditions
--FILE--
<?php

ob_start();

$mf = require_once(__DIR__.'/../../crystal.php');

$_SERVER['REQUEST_URI'] = '/page';
$_SERVER['SCRIPT_NAME'] = '/';

$reset = function ($method = 'GET') {
    unset($_SERVER['HTTP_IF_NONE_MATCH'], $_SERVER['HTTP_IF_MODIFIED_SINCE'], $_SERVER['HTTP_IF_MATCH'], $_SERVER['HTTP_IF_UNMODIFIED_SINCE']);
    $_SERVER['REQUEST_METHOD'] = $method;
};
$b = function ($value) {
    return var_export($value, true);
};

$time = 1700000000; // Tue, 14 Nov 2023 22:13:20 GMT

// the header, with every kind of time
$response = $mf('response')->setLastModified($time);
echo $response->header('Last-Modified'), ' ', $response->lastModified(), "\n";
echo $mf('response')->setLastModified(new DateTimeImmutable('@'.$time))->header('Last-Modified'), "\n";
echo $mf('response')->setLastModified('2023-11-14 22:13:20 UTC')->lastModified(), "\n";

foreach ([[], ['bad date'], [-1]] as $arguments) {
    try {
        $mf('response')->setLastModified(...$arguments);
    } catch (InvalidArgumentException $e) {
        echo get_class($e), "\n";
    }
}

// the time of a file
$file = tempnam(sys_get_temp_dir(), 'crystal');
touch($file, $time);
echo $mf('response')->file($file)->setLastModified()->lastModified(), "\n";
unlink($file);

// If-Modified-Since
$reset();
echo $b($response->isNotModified()), "\n";
foreach ([$time + 100, $time, $time - 1] as $since) {
    $_SERVER['HTTP_IF_MODIFIED_SINCE'] = gmdate('D, d M Y H:i:s', $since).' GMT';
    echo $b($response->isNotModified()), ' ';
}
$_SERVER['HTTP_IF_MODIFIED_SINCE'] = 'not a date';
echo $b($response->isNotModified()), ' ';
$_SERVER['HTTP_IF_MODIFIED_SINCE'] = gmdate('D, d M Y H:i:s', $time).' GMT';
echo $b($mf('response')->isNotModified()), ' ';
echo $b($mf('response')->setLastModified($time)->setStatus(404)->isNotModified()), ' ';
$_SERVER['REQUEST_METHOD'] = 'POST';
echo $b($response->isNotModified()), "\n";

// If-None-Match wins over If-Modified-Since
$reset();
$_SERVER['HTTP_IF_MODIFIED_SINCE'] = gmdate('D, d M Y H:i:s', $time).' GMT';
$_SERVER['HTTP_IF_NONE_MATCH'] = '"v2"';
echo $b($mf('response')->setLastModified($time)->setEtag('v1')->isNotModified()), ' ';
$_SERVER['HTTP_IF_NONE_MATCH'] = '"v1"';
echo $b($mf('response')->setLastModified($time + 1000)->setEtag('v1')->isNotModified()), "\n";

// If-Match: strong comparison
$reset('PUT');
echo $b($mf('response')->setEtag('v1')->isPreconditionFailed()), ' ';
foreach (['"v1"', '"v0", "v1"', '*', '"v2"', 'W/"v1"'] as $header) {
    $_SERVER['HTTP_IF_MATCH'] = $header;
    echo $b($mf('response')->setEtag('v1')->isPreconditionFailed()), ' ';
}
echo $b($mf('response')->setEtag('v1', true)->isPreconditionFailed()), ' ';
echo $b($mf('response')->isPreconditionFailed()), "\n";

// If-Unmodified-Since
$reset('DELETE');
foreach ([$time + 100, $time, $time - 1] as $since) {
    $_SERVER['HTTP_IF_UNMODIFIED_SINCE'] = gmdate('D, d M Y H:i:s', $since).' GMT';
    echo $b($mf('response')->setLastModified($time)->isPreconditionFailed()), ' ';
}
// If-Match has the precedence
$_SERVER['HTTP_IF_MATCH'] = '"v1"';
echo $b($mf('response')->setEtag('v1')->setLastModified($time)->isPreconditionFailed()), ' ';
$_SERVER['HTTP_IF_UNMODIFIED_SINCE'] = 'not a date';
unset($_SERVER['HTTP_IF_MATCH']);
echo $b($mf('response')->setLastModified($time)->isPreconditionFailed()), "\n";

// If-None-Match on the methods that change the resource: create only what doesn't exist
$reset('PUT');
$_SERVER['HTTP_IF_NONE_MATCH'] = '*';
echo $b($mf('response')->isPreconditionFailed()), ' ';
echo $b($mf('response')->setEtag('v1')->isPreconditionFailed()), ' ';
$_SERVER['HTTP_IF_NONE_MATCH'] = '"v1"';
echo $b($mf('response')->setEtag('v1')->isPreconditionFailed()), ' ';
$_SERVER['HTTP_IF_NONE_MATCH'] = '"v2"';
echo $b($mf('response')->setEtag('v1')->isPreconditionFailed()), ' ';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_IF_NONE_MATCH'] = '"v1"';
echo $b($mf('response')->setEtag('v1')->isPreconditionFailed()), "\n";

// a route answering 304 with the Last-Modified header only
$reset();
$_SERVER['HTTP_IF_MODIFIED_SINCE'] = gmdate('D, d M Y H:i:s', $time).' GMT';

$mf('/page', function () use ($mf, $time) {
    return $mf('response')->setBody('Hello')->setLastModified($time);
});

register_shutdown_function(function () {
    echo "\n";
    var_dump(http_response_code());
});

?>
--EXPECT--
Tue, 14 Nov 2023 22:13:20 GMT 1700000000
Tue, 14 Nov 2023 22:13:20 GMT
1700000000
InvalidArgumentException
InvalidArgumentException
InvalidArgumentException
1700000000
false
true true false false false false false
false true
false false false false true true true true
false false true false false
false true true false false

int(304)
