--TEST--
The remember-me cookie of a token used by a parallel request can be kept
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

$auth = $mf('auth');
$db->create('users', ['id' => 1, 'email' => 'alice@example.com', 'password' => $auth->hash('secret')]);
$auth->useDatabase();
$auth->rememberWithDatabase();

$expire = function () use ($auth) {
    $_SESSION = [];
    $reflection = new ReflectionProperty($auth, 'user');
    if (PHP_VERSION_ID < 80100) {
        $reflection->setAccessible(true);
    }
    $reflection->setValue($auth, false);
};

$auth->attempt('alice@example.com', 'secret', true);
$cookie = $_COOKIE['crystal_remember'];

// a first request replaces the token
$expire();
var_dump($auth->check());

// a second request with the same cookie: by default the cookie is removed
$_COOKIE['crystal_remember'] = $cookie;
$expire();
var_dump($auth->check(), isset($_COOKIE['crystal_remember']));

// kept on request
$_COOKIE['crystal_remember'] = $cookie;
$auth->keepUnknownRememberCookie();
$expire();
var_dump($auth->check(), isset($_COOKIE['crystal_remember']));

// a wrong validator is removed anyway
$auth->attempt('alice@example.com', 'secret', true);
list($selector) = explode(':', $_COOKIE['crystal_remember']);
$_COOKIE['crystal_remember'] = $selector.':'.str_repeat('0', 64);
$expire();
var_dump($auth->check(), isset($_COOKIE['crystal_remember']));

session_destroy();

?>
--EXPECT--
bool(true)
bool(false)
bool(false)
bool(false)
bool(true)
bool(false)
bool(false)
