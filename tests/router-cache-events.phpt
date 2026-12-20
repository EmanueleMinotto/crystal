--TEST--
Events dispatched by the cache and the router
--FILE--
<?php

$mf = require_once(__DIR__.'/../crystal.php');

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['SCRIPT_NAME'] = '/';
$_SERVER['REQUEST_URI'] = '/users/7';

foreach (['cache:hit', 'cache:miss', 'cache:written', 'cache:deleted', 'cache:cleared', 'router:matched', 'router:notfound'] as $name) {
    $mf('listener')->on($name, function ($event) use ($name) {
        echo $name.' '.($event->key ?? $event->path ?? '-')."\n";

        return $event;
    });
}

$cache = $mf('cache');
$cache::setDriver('array');

var_dump($cache->get('a', 'default'));
$cache->set('a', null);
var_dump($cache->get('a', 'default'));
$cache->withNamespace('n')->delete('b');
$cache->clear();

$mf('/users/(?<id>\d+)', function ($id) {
    echo "user $id\n";
});

?>
--EXPECT--
cache:miss a
string(7) "default"
cache:written a
cache:hit a
NULL
cache:deleted n:b
cache:cleared -
router:matched /users/7
user 7
