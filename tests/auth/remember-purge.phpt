--TEST--
Remember me: the tokens that expired are removed
--FILE--
<?php

ob_start();
ini_set('session.save_path', sys_get_temp_dir());
ini_set('session.use_cookies', '0');

$mf = require_once(__DIR__.'/../../crystal.php');

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SCRIPT_NAME'] = '/';

$db = $mf('database');
$db::setPdo(new PDO('sqlite::memory:'));
$db->query('CREATE TABLE users (id INTEGER PRIMARY KEY, email TEXT NOT NULL, password TEXT NOT NULL)');
$db->create('users', ['id' => 1, 'email' => 'alice@example.com', 'password' => 'x']);

$auth = $mf('auth');
$auth->useDatabase();
$auth->rememberWithDatabase();

// a user who never came back, and a token still valid
$auth->login(['id' => 1], true);
$db->create('crystal_remember_tokens', ['selector' => 'old', 'hash' => 'x', 'user_id' => '2', 'expires' => time() - 10]);
$db->create('crystal_remember_tokens', ['selector' => 'valid', 'hash' => 'x', 'user_id' => '3', 'expires' => time() + 1000]);

mt_srand(1);

for ($i = 0; $i < 200; ++$i) {
    $auth->login(['id' => 1], true);
}

$selectors = array_column($db->query('SELECT selector FROM crystal_remember_tokens'), 'selector');
var_dump(in_array('old', $selectors, true), in_array('valid', $selectors, true));

?>
--EXPECT--
bool(false)
bool(true)
