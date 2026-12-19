--TEST--
Request identifiers and the W3C Trace Context
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$request = $mf('request');

// the request identifier
unset($_SERVER['HTTP_X_REQUEST_ID']);
$id = $request->id();
echo strlen($id), ' ', preg_match('/^[0-9a-f]{32}$/', $id), ' ', var_export($id === $request->id(), true), ' ', var_export($id === $request->attribute('request_id'), true), "\n";

foreach (['abc-123_DEF.4:5', str_repeat('a', 128), str_repeat('a', 129), 'with space', "bad\nid", "trailing\n", '', 'ü'] as $value) {
    $request->setAttribute('request_id', null);
    $_SERVER['HTTP_X_REQUEST_ID'] = $value;
    echo strlen($request->id()) === 32 && $request->id() !== $value ? 'new' : 'kept', ' ';
}
echo "\n";

// traceparent
$show = function ($header) use ($request) {
    if (is_null($header)) {
        unset($_SERVER['HTTP_TRACEPARENT']);
    } else {
        $_SERVER['HTTP_TRACEPARENT'] = $header;
    }

    $trace = $request->trace();

    return is_null($trace) ? 'null' : implode(' ', [$trace['version'], $trace['trace_id'], $trace['parent_id'], $trace['flags'], var_export($trace['sampled'], true)]);
};

echo $show('00-0af7651916cd43dd8448eb211c80319c-b7ad6b7169203331-01'), "\n";
echo $show(' 00-0af7651916cd43dd8448eb211c80319c-b7ad6b7169203331-00 '), "\n";
echo $show('00-00000000000000000000000000000abc-0000000000000abc-03'), "\n";
echo $show('01-0af7651916cd43dd8448eb211c80319c-b7ad6b7169203331-01-extra-fields'), "\n";
foreach ([
    null,
    '',
    '00-0af7651916cd43dd8448eb211c80319c-b7ad6b7169203331-01-extra',
    'ff-0af7651916cd43dd8448eb211c80319c-b7ad6b7169203331-01',
    '00-00000000000000000000000000000000-b7ad6b7169203331-01',
    '00-0af7651916cd43dd8448eb211c80319c-0000000000000000-01',
    '00-0AF7651916CD43DD8448EB211C80319C-b7ad6b7169203331-01',
    '00-0af7651916cd43dd8448eb211c80319-b7ad6b7169203331-01',
    '00-0af7651916cd43dd8448eb211c80319c-b7ad6b7169203331',
    'garbage',
] as $header) {
    echo $show($header), ' ';
}
echo "\n";

// the header to send to the other servers: the trace of the request with a new span
$_SERVER['HTTP_TRACEPARENT'] = '00-0af7651916cd43dd8448eb211c80319c-b7ad6b7169203331-01';
$outgoing = $request->traceparent();
echo preg_match('/^00-0af7651916cd43dd8448eb211c80319c-[0-9a-f]{16}-01$/', $outgoing), ' ', var_export($outgoing === $request->traceparent(), true), ' ', var_export(false !== strpos($outgoing, 'b7ad6b7169203331'), true), "\n";

// without it a new trace is started, the same for the whole request
$request = $mf('request');
$request->setAttribute('span_id', null);
unset($_SERVER['HTTP_TRACEPARENT']);
$new = $request->traceparent();
echo preg_match('/^00-[0-9a-f]{32}-[0-9a-f]{16}-00$/', $new), ' ', var_export($new === $request->traceparent(), true), "\n";

// the middleware
$mf('logger')->resetContext();
$request->setAttribute('request_id', null);
$_SERVER['HTTP_X_REQUEST_ID'] = 'req-42';
$_SERVER['HTTP_TRACEPARENT'] = '00-0af7651916cd43dd8448eb211c80319c-b7ad6b7169203331-01';

$response = $mf('http')->tracing()($request, function () use ($mf) {
    return $mf('response')->setBody('Hello');
});
echo $response->header('X-Request-Id'), ' ', json_encode($mf('logger')->getContext()), "\n";

// the callback decides
$response = $mf('http')->tracing()($request, function () use ($mf) {
    return $mf('response')->setHeader('X-Request-Id', 'mine');
});
echo $response->header('X-Request-Id'), "\n";

?>
--EXPECT--
32 1 true true
kept kept new new new new new new 
00 0af7651916cd43dd8448eb211c80319c b7ad6b7169203331 01 true
00 0af7651916cd43dd8448eb211c80319c b7ad6b7169203331 00 false
00 00000000000000000000000000000abc 0000000000000abc 03 true
01 0af7651916cd43dd8448eb211c80319c b7ad6b7169203331 01 true
null null null null null null null null null null 
1 true false
1 true
req-42 {"request_id":"req-42","trace_id":"0af7651916cd43dd8448eb211c80319c"}
mine
