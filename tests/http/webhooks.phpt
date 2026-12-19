--TEST--
HTTP middlewares: signed webhooks
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf('errors')->enable();

$http = $mf('http');

// the test vector of the Standard Webhooks specification
$secret = 'whsec_MfKQ9r8GKYqrTwjUPD8ILPZIo2LaLaSw';
$body = '{"test": 2432232314}';
$headers = $http->signWebhook($secret, $body, ['id' => 'msg_p5jXN8AQM9LWM0D4loKWxJek', 'timestamp' => 1614265330]);
echo json_encode($headers), "\n";
echo $http->signWebhook('MfKQ9r8GKYqrTwjUPD8ILPZIo2LaLaSw', $body, ['id' => 'msg_p5jXN8AQM9LWM0D4loKWxJek', 'timestamp' => 1614265330])['webhook-signature'], "\n";

// the secrets
$new = $http->webhookSecret();
echo preg_match('/^whsec_[A-Za-z0-9+\/]{43}=$/', $new), ' ', var_export($new !== $http->webhookSecret(), true), "\n";
$generated = $http->signWebhook($new, 'x');
echo preg_match('/^msg_[0-9a-f]{24}$/', $generated['webhook-id']), ' ', var_export(abs($generated['webhook-timestamp'] - time()) < 5, true), ' ', preg_match('/^v1,[A-Za-z0-9+\/]{43}=$/', $generated['webhook-signature']), "\n";

foreach (['', 'whsec_', 'not base64!', 'whsec_%%%'] as $invalid) {
    try {
        $http->signWebhook($invalid, 'x');
    } catch (InvalidArgumentException $e) {
        echo 'invalid ';
    }
    try {
        $http->webhook($invalid);
    } catch (InvalidArgumentException $e) {
        echo 'invalid ';
    }
}
echo "\n";

// the middleware: the standard scheme
$request = $mf('request');

$call = function ($middleware, array $headers, $payload) use ($mf, $request) {
    foreach (['HTTP_WEBHOOK_ID', 'HTTP_WEBHOOK_TIMESTAMP', 'HTTP_WEBHOOK_SIGNATURE', 'HTTP_X_SIGNATURE', 'HTTP_X_HUB_SIGNATURE_256'] as $name) {
        unset($_SERVER[$name]);
    }
    foreach ($headers as $name => $value) {
        $_SERVER['HTTP_'.strtoupper(str_replace('-', '_', $name))] = $value;
    }

    $request->setBody($payload);
    $request->setAttribute('webhook_id', null);

    $response = $middleware($request, function () use ($mf) {
        return $mf('response')->setStatus(204);
    });

    return $response->status().(is_null($request->attribute('webhook_id')) ? '' : ' id');
};

$webhook = $http->webhook($secret);
$payload = '{"event":"paid"}';
$signed = $http->signWebhook($secret, $payload);

echo $call($webhook, $signed, $payload), "\n";
echo $call($webhook, $signed, $payload.' '), "\n";
echo $call($webhook, [], $payload), "\n";
echo $call($webhook, ['webhook-signature' => $signed['webhook-signature']], $payload), "\n";
echo $call($webhook, ['webhook-id' => $signed['webhook-id'], 'webhook-timestamp' => $signed['webhook-timestamp']], $payload), "\n";
echo $call($webhook, ['webhook-id' => 'other'] + $signed, $payload), "\n";
echo $call($webhook, ['webhook-signature' => 'v1,'.base64_encode('nope')] + $signed, $payload), "\n";
echo $call($webhook, ['webhook-signature' => 'v2,'.substr($signed['webhook-signature'], 3)] + $signed, $payload), "\n";
echo $call($webhook, ['webhook-signature' => substr($signed['webhook-signature'], 3)] + $signed, $payload), "\n";
echo $call($http->webhook($http->webhookSecret()), $signed, $payload), "\n";

// the secret can be rotated: more signatures
echo $call($webhook, ['webhook-signature' => 'v1,'.base64_encode('old').' '.$signed['webhook-signature']] + $signed, $payload), ' ';
echo $call($webhook, ['webhook-signature' => $signed['webhook-signature'].' v1,'.base64_encode('old')] + $signed, $payload), "\n";

// the timestamp: too old, in the future, not a number
foreach ([time() - 301, time() + 301, time() - 299, time() + 299] as $timestamp) {
    echo $call($webhook, $http->signWebhook($secret, $payload, ['timestamp' => $timestamp]), $payload), ' ';
}
echo $call($http->webhook($secret, ['tolerance' => 10]), $http->signWebhook($secret, $payload, ['timestamp' => time() - 11]), $payload), ' ';
echo $call($http->webhook($secret, ['tolerance' => 10]), $http->signWebhook($secret, $payload, ['timestamp' => time() - 9]), $payload), ' ';
echo $call($webhook, ['webhook-timestamp' => 'abc'] + $signed, $payload), "\n";

// the hmac scheme: GitHub
$github = $http->webhook('s3cret', ['scheme' => 'hmac', 'header' => 'X-Hub-Signature-256']);
$good = 'sha256='.hash_hmac('sha256', $payload, 's3cret');
echo $call($github, ['X-Hub-Signature-256' => $good], $payload), ' ';
echo $call($github, ['X-Hub-Signature-256' => $good], $payload.'!'), ' ';
echo $call($github, ['X-Hub-Signature-256' => hash_hmac('sha256', $payload, 's3cret')], $payload), ' ';
echo $call($github, [], $payload), ' ';
echo $call($github, ['X-Hub-Signature-256' => 'sha256='], $payload), "\n";

// the hmac scheme, with the default header and other encodings
$plain = $http->webhook('s3cret', ['scheme' => 'hmac', 'prefix' => '']);
echo $call($plain, ['X-Signature' => hash_hmac('sha256', $payload, 's3cret')], $payload), ' ';
$base64 = $http->webhook('s3cret', ['scheme' => 'hmac', 'prefix' => 'sig=', 'encoding' => 'base64', 'algorithm' => 'sha512']);
echo $call($base64, ['X-Signature' => 'sig='.base64_encode(hash_hmac('sha512', $payload, 's3cret', true))], $payload), ' ';
echo $call($base64, ['X-Signature' => 'sig='.hash_hmac('sha512', $payload, 's3cret')], $payload), "\n";

?>
--EXPECT--
{"webhook-id":"msg_p5jXN8AQM9LWM0D4loKWxJek","webhook-timestamp":"1614265330","webhook-signature":"v1,g0hM9SsE+OTPJTGt\/tmIKtSyZlE3uFJELVlNIOLJ1OE="}
v1,g0hM9SsE+OTPJTGt/tmIKtSyZlE3uFJELVlNIOLJ1OE=
1 true
1 true 1
invalid invalid invalid invalid invalid invalid invalid invalid 
204 id
401
401
401
401
401
401
401
401
401
204 id 204 id
401 401 204 id 204 id 401 204 id 401
204 401 401 401 401
204 204 401
