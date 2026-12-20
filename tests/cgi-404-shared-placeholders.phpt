--TEST--
404 CGI usage with routes sharing a placeholder name
--FILE--
<?php

$mf = require_once(__DIR__.'/../crystal.php');

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/nothing';
$_SERVER['SCRIPT_NAME'] = '/';

$mf->get('/users/{id}', function ($id) {
    echo 'user';
});

$mf->get('/posts/{id}', function ($id) {
    echo 'post';
});

$mf($mf('router:not-found'), function () {
    echo 'Error 404: Page not Found';
});

?>
--EXPECT--
Error 404: Page not Found
