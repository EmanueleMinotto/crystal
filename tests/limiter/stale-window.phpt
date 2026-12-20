--TEST--
Hits: a counter the driver kept after the end of its window starts again
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$cache = $mf('cache');
$cache::setDriver('array');
$limiter = $mf('limiter');

// the window ended a second ago, the driver still has its counter
$base = 'crystal_limiter.'.sha1('user:1');
$cache->set($base.'.count', 5, 60);
$cache->set($base.'.reset', time() - 1, 60);

var_dump($limiter->hits('user:1'), $limiter->hit('user:1', 60), $limiter->availableIn('user:1') > 55);

// the hit given back by attempt() when over the limit
var_dump($limiter->attempt('user:1', 1, 60), $limiter->attempt('user:1', 1, 60), $limiter->hits('user:1'));

?>
--EXPECT--
int(0)
int(1)
bool(true)
bool(false)
bool(false)
int(1)
