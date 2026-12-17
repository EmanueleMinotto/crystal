--TEST--
Wiki: the avatar upload of the Upload page
--SKIPIF--
<?php if (!class_exists('finfo')) die('skip fileinfo is required'); ?>
--FILE--
<?php

require __DIR__.'/helpers.php';

$app = docs_app('Upload');
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');

$upload = function ($name, $content) use ($app) {
    $tmp = $app.'/tmp-'.uniqid();
    file_put_contents($tmp, $content);

    return docs_request($app, 'POST', '/avatar', ['headers' => ['Accept' => 'application/json'], 'files' => [
        'avatar' => ['name' => $name, 'type' => 'image/png', 'tmp_name' => $tmp, 'error' => 0, 'size' => strlen($content)],
    ]]);
};

$response = $upload('me.png', $png);
echo $response['status'], ' ', preg_replace('/[a-f0-9]{32}/', '<random>', $response['body']), "\n";
echo count(glob($app.'/storage/avatars/*.png')), "\n";

$response = $upload('me.png', 'not an image');
echo $response['status'], ' ', $response['body'], "\n";

$response = docs_request($app, 'POST', '/avatar', ['headers' => ['Accept' => 'application/json']]);
echo $response['status'], ' ', $response['body'], "\n";

?>
--EXPECT--
201 {"file":"<random>.png","size":70}
1
415 {"error":{"status":415,"title":"Unsupported Media Type","message":"This type of file is not allowed."}}
422 {"error":{"status":422,"title":"Unprocessable Content","message":"No file was uploaded."}}
