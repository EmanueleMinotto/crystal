--TEST--
Cache options: allowed classes and garbage collection of the filename driver
--SKIPIF--
<?php
if (!is_writable(sys_get_temp_dir())) {
    die('Skip: temp directory is not writable');
}
?>
--FILE--
<?php
$mf = require_once(__DIR__.'/../../crystal.php');

class CrystalCacheItem
{
    public $name = 'item';
}

$dir = sys_get_temp_dir().'/crystal_cache_options_'.getmypid();
mkdir($dir, 0777, true);

$mf(function () use ($mf, $dir) {
    $cache = $mf('cache');

    // default: objects are read back, like before the option existed
    $cache::setDriver('filename', $dir);
    $cache->set('object', new CrystalCacheItem());
    echo get_class($cache->get('object')), "\n";

    // allowed_classes false: a forged entry can't build objects
    $cache::setDriver('filename', $dir, ['allowed_classes' => false]);
    echo get_class($cache->get('object')), "\n";

    // a list of class names
    $cache::setDriver('filename', $dir, ['allowed_classes' => ['CrystalCacheItem']]);
    echo get_class($cache->get('object')), "\n";

    // a chain passes the options to its drivers
    $cache::setDriver('chain', [['filename', $dir]]);
    $cache->set('chained', new CrystalCacheItem());
    $cache::setDriver('chain', [['filename', $dir]], ['allowed_classes' => false]);
    echo get_class($cache->get('chained')), "\n";

    foreach ([['allowed_classes' => 'yes'], ['gc' => -1], ['typo' => true]] as $options) {
        try {
            $cache::setDriver('filename', $dir, $options);
        } catch (InvalidArgumentException $e) {
            echo $e->getMessage(), "\n";
        }
    }

    // expired files are kept without gc, even when other keys are written
    $expired = $dir.'/old.cache';
    file_put_contents($expired, serialize(['value' => 1, 'expires' => time() - 10]));
    $cache::setDriver('filename', $dir);
    $cache->set('other', 1);
    echo file_exists($expired) ? "expired file kept\n" : "expired file removed\n";

    // with gc 1 every write removes the expired files and keeps the others
    $cache::setDriver('filename', $dir, ['gc' => 1]);
    $cache->set('other', 2);
    echo file_exists($expired) ? "expired file kept\n" : "expired file removed\n";
    echo $cache->get('other'), "\n";

    // a missing directory doesn't raise warnings when clearing
    $cache::setDriver('filename', $dir);
    foreach (glob($dir.'/*') as $file) {
        unlink($file);
    }
    rmdir($dir);
    var_dump($cache->clear());
});
?>
--EXPECT--
CrystalCacheItem
__PHP_Incomplete_Class
CrystalCacheItem
__PHP_Incomplete_Class
The allowed_classes option must be a boolean or a list of class names
The gc option must be a non-negative integer
Unknown cache options: typo
expired file kept
expired file removed
2
bool(true)
