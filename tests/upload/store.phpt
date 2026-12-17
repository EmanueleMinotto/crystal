--TEST--
Upload: files are checked and stored with a random name
--SKIPIF--
<?php if (!class_exists('finfo')) die('skip fileinfo is required'); ?>
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    $upload = $mf('upload');
    $dir = sys_get_temp_dir().'/crystal-upload-'.uniqid();

    $file = function ($name, $content, $error = UPLOAD_ERR_OK) use ($dir) {
        $tmp = $dir.'-tmp-'.uniqid();
        file_put_contents($tmp, $content);

        return ['name' => $name, 'type' => 'image/png', 'tmp_name' => $tmp, 'error' => $error, 'size' => strlen($content)];
    };
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');

    // a valid image keeps the type of its content, not the one of the name
    $stored = $upload->store($file('avatar.txt', $png), $dir.'/nested', ['types' => ['image/*'], 'max_size' => 1000]);
    var_dump(preg_match('/^[a-f0-9]{32}\.png$/', $stored['name']));
    var_dump($stored['original'], $stored['type'], $stored['size'] === strlen($png), file_get_contents($stored['path']) === $png);

    function refused($upload, $file, $options = [])
    {
        try {
            $upload->store($file, sys_get_temp_dir().'/crystal-upload-refused', $options);
        } catch (RuntimeException $e) {
            return $e->getStatusCode().' '.$e->getMessage();
        }

        return 'stored';
    }

    echo refused($upload, $file('a.png', 'text'), ['types' => ['image/png', 'image/jpeg']]), "\n";
    echo refused($upload, $file('a.png', $png), ['max_size' => 10]), "\n";
    echo refused($upload, $file('a.csv', 'a,b'), ['extensions' => ['txt']]), "\n";
    echo refused($upload, $file('shell.php', 'x')), "\n";
    echo refused($upload, $file('shell.php.jpg', $png)), "\n";
    echo refused($upload, $file('..\\..\\evil.Phtml', 'x')), "\n";
    echo refused($upload, $file('big.png', 'x', UPLOAD_ERR_INI_SIZE)), "\n";
    echo refused($upload, $file('half.png', 'x', UPLOAD_ERR_PARTIAL)), "\n";
    echo refused($upload, $file('none.png', '', UPLOAD_ERR_NO_FILE)), "\n";
    echo refused($upload, $file('tmp.png', 'x', UPLOAD_ERR_NO_TMP_DIR)), "\n";
    echo refused($upload, null), "\n";
    echo refused($upload, ['name' => ['a', 'b'], 'tmp_name' => ['x', 'y'], 'error' => [0, 0]]), "\n";
    echo refused($upload, ['name' => 'x', 'tmp_name' => '/nonexistent', 'error' => 0]), "\n";

    // check() doesn't store anything
    var_dump($upload->check($file('a.png', $png), ['types' => ['image/png']]));
    var_dump($upload->check($file('a.png', $png), ['types' => ['application/pdf']]));

    // the content of a text file decides the extension, a binary one gets the extension of the name, or none
    echo substr($upload->store($file('data.xyz', 'abc'), $dir)['name'], -4), "\n";
    echo substr($upload->store($file('data.xyz', "\x00\x01\x02"), $dir)['name'], -4), "\n";
    var_dump(strlen($upload->store($file('no-extension', "\x00\x01\x02"), $dir)['name']));

    try {
        $upload->check([], ['unknown' => 1]);
    } catch (InvalidArgumentException $e) {
        echo $e->getMessage(), "\n";
    }

    // the files are in the directories, nothing else
    var_dump(count(glob($dir.'/nested/*')), count(array_filter(glob($dir.'/*'), 'is_file')));

    foreach (array_merge(glob($dir.'/nested/*'), glob($dir.'/*', GLOB_NOSORT), glob($dir.'-tmp-*')) as $path) {
        is_file($path) && unlink($path);
    }

    rmdir($dir.'/nested');
    rmdir($dir);
});

?>
--EXPECT--
int(1)
string(10) "avatar.txt"
string(9) "image/png"
bool(true)
bool(true)
415 This type of file is not allowed.
413 The file is too large.
415 This type of file is not allowed.
415 This type of file is not allowed.
415 This type of file is not allowed.
415 This type of file is not allowed.
413 The file is too large.
422 The file was only partially uploaded.
422 No file was uploaded.
500 The file can't be received by the server.
422 No file was uploaded.
422 No file was uploaded.
422 No file was uploaded.
NULL
string(33) "This type of file is not allowed."
.txt
.xyz
int(32)
Unknown upload options: unknown.
int(1)
int(3)
