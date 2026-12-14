--TEST--
Container make(), aliases and not found entries
--FILE--
<?php

namespace Test;

$mf = require_once(__DIR__.'/../crystal.php');

class Plain {}

class WithEmptyConstructor
{
    public function __construct() {}
}

$mf(function () use ($mf) {
    $container = $mf('container');

    // a class without parameters, built once
    var_dump($container->make('Test\\Plain') === $container->make('Test\\Plain'));
    var_dump(get_class($container->make('Test\\WithEmptyConstructor')));

    // an alias returns the shared instance
    $container->alias('plain', 'Test\\Plain');
    var_dump($container->get('plain') === $container->make('Test\\Plain'));

    try {
        $container->make('Test\\Missing');
    } catch (\Exception $e) {
        echo $e->getMessage(), "\n";
    }

    // very long identifiers are not compared with the known entries to suggest one
    try {
        $container->get(str_repeat('a', 300));
    } catch (\Exception $e) {
        echo strlen($e->getMessage()) > 300 ? "not found\n" : "ko\n";
    }
});

?>
--EXPECT--
bool(true)
string(25) "Test\WithEmptyConstructor"
bool(true)
Class "Test\Missing" does not exist.
not found
