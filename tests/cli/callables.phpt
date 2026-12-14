--TEST--
CLI callbacks can be methods, invokable objects and static methods
--FILE--
<?php

class Command
{
    public function run($name) { echo 'method ', $name, "\n"; }

    public function __invoke($name) { echo 'invokable ', $name, "\n"; }

    public static function stat($name) { echo 'static ', $name, "\n"; }
}

$GLOBALS['argv'] = array('script.php', 'Alice');

$mf = require_once(__DIR__.'/../../crystal.php');

$mf('cli')->enable();

// the lower the priority, the earlier it runs
$mf(new Command(), 1);
$mf(array('Command', 'stat'), 2);
$mf(array(new Command(), 'run'), 3);

// a "Class::method" string is not a service name for $mf(), the service gets it directly
$mf('cli')->invoke('Command::stat');

?>
--EXPECT--
static Alice
invokable Alice
static Alice
method Alice
