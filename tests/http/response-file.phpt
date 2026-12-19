--TEST--
Files and downloads
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$path = sys_get_temp_dir().'/crystal-response-file.txt';
file_put_contents($path, 'Hello file');

$response = $mf('response')->file($path);
echo $response->header('Content-Type'), ' ', $response->header('Content-Length'), ' [', $response->body(), "]\n";

// the media type can be set
echo $mf('response')->file($path, 'text/csv')->header('Content-Type'), "\n";
echo $mf('response')->setHeader('Content-Type', 'text/x-custom')->file($path)->header('Content-Type'), "\n";

// attachments, the name is safe for the header
echo $mf('response')->download($path)->header('Content-Disposition'), "\n";
echo $mf('response')->download($path, 'report 2026.txt')->header('Content-Disposition'), "\n";
echo $mf('response')->download($path, "a\"b\r\nX-Injected: 1/é.txt")->header('Content-Disposition'), "\n";

// the entity tag identifies the file
$etag = $mf('response')->file($path)->setEtag()->etag();
var_dump($etag === $mf('response')->file($path)->setEtag()->etag());
file_put_contents($path, 'Hello file, changed');
var_dump($etag === $mf('response')->file($path)->setEtag()->etag());

// a body replaces the file
echo $mf('response')->file($path)->setBody('Plain')->body(), "\n";

// the file is sent by send()
ob_start();
@$mf('response')->file($path)->send(); // the headers can't be sent from a test
$sent = ob_get_clean();
echo "[$sent]\n";

try {
    $mf('response')->file($path.'.missing');
} catch (InvalidArgumentException $e) {
    echo 'Missing file', "\n";
}

unlink($path);

?>
--EXPECT--
text/plain 10 []
text/csv
text/x-custom
attachment; filename="crystal-response-file.txt"; filename*=UTF-8''crystal-response-file.txt
attachment; filename="report 2026.txt"; filename*=UTF-8''report%202026.txt
attachment; filename="a_b_X-Injected: 1___.txt"; filename*=UTF-8''a_b_X-Injected%3A%201_%C3%A9.txt
bool(true)
bool(false)
Plain
[Hello file, changed]
Missing file
