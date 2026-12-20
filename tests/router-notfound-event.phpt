--TEST--
Router: event of the requests without a route
--FILE--
<?php

$mf = require_once(__DIR__.'/../crystal.php');

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['SCRIPT_NAME'] = '/';
$_SERVER['REQUEST_URI'] = '/missing';

foreach (['cache:hit', 'cache:miss', 'cache:written', 'cache:deleted', 'cache:cleared', 'router:matched', 'router:notfound'] as $name) {
    $mf('listener')->on($name, function ($event) use ($name) {
        echo $name.' '.($event->key ?? $event->path ?? '-')."\n";

        return $event;
    });
}

$mf('/users', function () {
    echo "never\n";
});

?>
--EXPECT--
router:notfound /missing
