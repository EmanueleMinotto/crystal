--TEST--
Upload: block_active refuses the files a browser runs
--SKIPIF--
<?php if (!class_exists('finfo')) die('skip fileinfo is required'); ?>
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    $upload = $mf('upload');
    $dir = sys_get_temp_dir().'/crystal-upload-active-'.uniqid();

    $file = function ($name, $content) use ($dir) {
        $tmp = $dir.'-tmp-'.uniqid();
        file_put_contents($tmp, $content);

        return ['name' => $name, 'type' => 'text/plain', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => strlen($content)];
    };

    $try = function ($file, $options) use ($upload, $dir) {
        try {
            return 'stored '.pathinfo($upload->store($file, $dir, $options)['name'], PATHINFO_EXTENSION);
        } catch (RuntimeException $e) {
            return $e->getStatusCode();
        }
    };

    $svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';

    // allowed unless asked
    echo $try($file('a.html', '<html><script>alert(1)</script></html>'), []), "\n";

    $block = ['block_active' => true];
    echo $try($file('a.html', 'text'), $block), "\n";
    echo $try($file('a.txt', '<html><body><script>alert(1)</script></body></html>'), $block), "\n";
    echo $try($file('a.png', $svg), $block), "\n";
    echo $try($file('a.SVG', 'text'), $block), "\n";
    // the detection of the type depends on libmagic: the beginning of the text files is checked too
    echo $try($file('a.txt', 'x <svg onload=alert(1)>'), $block), "\n";
    echo $try($file('a.txt', 'hello'), $block), "\n";
});

?>
--EXPECT--
stored html
415
415
415
415
415
stored txt
