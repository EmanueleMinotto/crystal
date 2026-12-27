--TEST--
Router: HEAD requests answered by the GET routes, when enabled
--FILE--
<?php

$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REQUEST_METHOD'] = 'HEAD';

$mf = require_once(__DIR__.'/../../crystal.php');

$mf('router')->matchHead();

$mf->post('/', function () {
    echo 'post';
});
$mf->get('/', function () {
    echo 'get';
});

?>
--EXPECT--
get
