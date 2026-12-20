--TEST--
Processes incrementing the same counter of the filename driver lose no counts
--SKIPIF--
<?php

if (!function_exists('proc_open')) {
    die('Skip: proc_open is required');
}

?>
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$dir = sys_get_temp_dir().'/crystal-increment-'.uniqid();
mkdir($dir);

$code = '$mf = require '.var_export(realpath(__DIR__.'/../../crystal.php'), true).';'
    .'$mf("cache")::setDriver("filename", '.var_export($dir, true).');'
    .'for ($i = 0; $i < 50; $i++) { $mf("cache")->increment("total", 60); }';

$processes = [];

for ($i = 0; $i < 4; $i++) {
    $processes[] = proc_open(
        escapeshellarg(PHP_BINARY).' -r '.escapeshellarg($code),
        [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
        $pipes
    );
}

foreach ($processes as $process) {
    proc_close($process);
}

$mf('cache')::setDriver('filename', $dir);
var_dump($mf('cache')->get('total'));

foreach (array_diff(scandir($dir), ['.', '..']) as $file) {
    unlink($dir.'/'.$file);
}
rmdir($dir);

?>
--EXPECT--
int(200)
