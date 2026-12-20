--TEST--
The values of a form without the fields listed by the caller
--FILE--
<?php

ob_start();
ini_set('session.save_path', sys_get_temp_dir());
ini_set('session.use_cookies', '0');

$mf = require_once(__DIR__.'/../../crystal.php');

$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REQUEST_URI'] = '/pay';
$_SERVER['SCRIPT_NAME'] = '/';

$session = $mf('session');

$session->flashInput(['name' => 'Alice', 'card_number' => '4111', 'password' => 'secret'], ['card_number']);
var_dump($session->old('name'), $session->old('card_number', 'none'), $session->old('password', 'none'));

// without the argument every other field is stored, as always
$session->flashInput(['name' => 'Bob', 'card_number' => '4111']);
var_dump($session->old('name'), $session->old('card_number'));

session_destroy();

?>
--EXPECT--
string(5) "Alice"
string(4) "none"
string(4) "none"
string(3) "Bob"
string(4) "4111"
