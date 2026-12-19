--TEST--
Files: range requests
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$path = sys_get_temp_dir().'/crystal-response-ranges.txt';
file_put_contents($path, '0123456789'); // 10 bytes
touch($path, 1700000000);

$reset = function () {
    unset($_SERVER['HTTP_RANGE'], $_SERVER['HTTP_IF_RANGE'], $_SERVER['HTTP_IF_NONE_MATCH']);
    $_SERVER['REQUEST_METHOD'] = 'GET';
};

// sends the file and shows what the client receives
$send = function ($range, $configure = null) use ($mf, $path, $reset) {
    $reset();

    if (!is_null($range)) {
        $_SERVER['HTTP_RANGE'] = $range;
    }

    $response = $mf('response')->file($path)->acceptRanges();

    if (!is_null($configure)) {
        $response = $configure($response);
    }

    ob_start();
    @$response->send(); // the headers can't be sent from a test
    $body = ob_get_clean();

    return sprintf('%d [%s] %s %s', $response->status(), $body, $response->header('Content-Length') ?: '-', $response->header('Content-Range') ?: '-');
};

// the header only when enabled
echo $mf('response')->file($path)->header('Accept-Ranges') ?: '-', ' ';
echo $mf('response')->file($path)->acceptRanges()->header('Accept-Ranges'), ' ';
echo $mf('response')->file($path)->acceptRanges()->acceptRanges(false)->header('Accept-Ranges') ?: '-', "\n";

// without acceptRanges() the range is ignored
$reset();
$_SERVER['HTTP_RANGE'] = 'bytes=0-3';
ob_start();
@$mf('response')->file($path)->send();
echo ob_get_clean(), "\n";

echo $send(null), "\n";
echo $send('bytes=0-3'), "\n";
echo $send('bytes=4-'), "\n";
echo $send('bytes=-3'), "\n";
echo $send('bytes=5-100'), "\n";
echo $send('bytes=9-9'), "\n";
echo $send('bytes=-100'), "\n";
echo $send(' bytes = 2 - 3 '), "\n";

// not satisfiable
echo $send('bytes=10-'), "\n";
echo $send('bytes=20-30'), "\n";
echo $send('bytes=-0'), "\n";

// ignored: the whole file
foreach (['bytes=0-1,4-5', 'items=0-3', 'bytes=-', 'bytes=5-2', 'bytes=a-b', 'garbage'] as $range) {
    echo $send($range), "\n";
}

// only GET requests, and 200 responses
echo $send('bytes=0-3', function ($response) {
    $_SERVER['REQUEST_METHOD'] = 'HEAD';

    return $response;
}), "\n";
echo $send('bytes=0-3', function ($response) {
    return $response->setStatus(404);
}), "\n";

// If-Range: the entity tag or the date must be the current one
echo $send('bytes=0-3', function ($response) {
    $_SERVER['HTTP_IF_RANGE'] = '"v1"';

    return $response->setEtag('v1');
}), "\n";
echo $send('bytes=0-3', function ($response) {
    $_SERVER['HTTP_IF_RANGE'] = '"v0"';

    return $response->setEtag('v1');
}), "\n";
echo $send('bytes=0-3', function ($response) {
    $_SERVER['HTTP_IF_RANGE'] = 'W/"v1"';

    return $response->setEtag('v1', true);
}), "\n";
echo $send('bytes=0-3', function ($response) {
    $_SERVER['HTTP_IF_RANGE'] = '"v1"';

    return $response;
}), "\n";
echo $send('bytes=0-3', function ($response) {
    $_SERVER['HTTP_IF_RANGE'] = 'Tue, 14 Nov 2023 22:13:20 GMT';

    return $response->setLastModified();
}), "\n";
echo $send('bytes=0-3', function ($response) {
    $_SERVER['HTTP_IF_RANGE'] = 'Tue, 14 Nov 2023 22:13:19 GMT';

    return $response->setLastModified();
}), "\n";
echo $send('bytes=0-3', function ($response) {
    $_SERVER['HTTP_IF_RANGE'] = 'not a date';

    return $response->setLastModified();
}), "\n";

// the client has the file: 304, not a range
echo $send('bytes=0-3', function ($response) {
    $_SERVER['HTTP_IF_NONE_MATCH'] = '"v1"';

    return $response->setEtag('v1');
}), "\n";

// the range() method
$reset();
$_SERVER['HTTP_RANGE'] = 'bytes=2-4';
var_dump($mf('response')->file($path)->range());
var_dump($mf('response')->file($path)->acceptRanges()->range());
var_dump($mf('response')->acceptRanges()->range());

// a body replaces the file
echo $mf('response')->file($path)->acceptRanges()->setBody('Plain')->range() === null ? 'null' : 'range', "\n";

// large files are streamed in chunks
file_put_contents($path, str_repeat('abcdefghij', 2000)); // 20000 bytes
echo $send('bytes=5-19994') === sprintf('206 [%s] 19990 bytes 5-19994/20000', substr(str_repeat('abcdefghij', 2000), 5, 19990)) ? 'chunks ok' : 'chunks ko', "\n";

unlink($path);

?>
--EXPECT--
- bytes -
0123456789
200 [0123456789] 10 -
206 [0123] 4 bytes 0-3/10
206 [456789] 6 bytes 4-9/10
206 [789] 3 bytes 7-9/10
206 [56789] 5 bytes 5-9/10
206 [9] 1 bytes 9-9/10
206 [0123456789] 10 bytes 0-9/10
206 [23] 2 bytes 2-3/10
416 [] - bytes */10
416 [] - bytes */10
416 [] - bytes */10
200 [0123456789] 10 -
200 [0123456789] 10 -
200 [0123456789] 10 -
200 [0123456789] 10 -
200 [0123456789] 10 -
200 [0123456789] 10 -
200 [] 10 -
404 [0123456789] 10 -
206 [0123] 4 bytes 0-3/10
200 [0123456789] 10 -
200 [0123456789] 10 -
200 [0123456789] 10 -
206 [0123] 4 bytes 0-3/10
200 [0123456789] 10 -
200 [0123456789] 10 -
304 [] - -
NULL
array(2) {
  [0]=>
  int(2)
  [1]=>
  int(4)
}
NULL
null
chunks ok
