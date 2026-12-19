--TEST--
Cookies: prefixes and partitioned cookies
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

unset($_SERVER['HTTPS']);

// the default cookies are the same
$response = $mf('response')->cookie('theme', 'dark & light', ['expires' => 2000000000]);
echo json_encode(array_keys($response->cookies())), ' ', var_export($response->cookies()['theme'][1]['secure'], true), "\n";
echo var_export(array_key_exists('partitioned', $response->cookies()['theme'][1]), true), ' ', var_export(array_key_exists('prefix', $response->cookies()['theme'][1]), true), "\n";
echo preg_replace('/Max-Age=[1-9][0-9]*/', 'Max-Age=N', $response->cookieHeader('theme')), "\n";
var_dump($response->cookieHeader('missing'));

// __Host-: secure, for the whole host
$response = $mf('response')
    ->cookie('sid', 'abc', ['prefix' => 'host', 'path' => '/app', 'domain' => 'example.com', 'secure' => false, 'httponly' => true])
    ->cookie('token', 'x', ['prefix' => 'secure', 'domain' => 'example.com', 'path' => '/api']);
echo json_encode(array_keys($response->cookies())), "\n";
echo $response->cookieHeader('__Host-sid'), "\n";
echo $response->cookieHeader('__Secure-token'), "\n";

// forgetting them
echo $mf('response')->forgetCookie('sid', ['prefix' => 'host'])->cookieHeader('__Host-sid') > '' ? 'forgotten' : '', "\n";
echo preg_replace('/Expires=[^;]+; /', 'Expires=...; ', $mf('response')->forgetCookie('sid', ['prefix' => 'host'])->cookieHeader('__Host-sid')), "\n";

// partitioned cookies (CHIPS)
$response = $mf('response')
    ->cookie('widget', 'on', ['partitioned' => true, 'expires' => 2000000000])
    ->cookie('other', 'on', ['partitioned' => true, 'samesite' => 'Strict', 'secure' => false, 'httponly' => false, 'domain' => 'example.com', 'path' => '/embed']);
echo preg_replace('/Max-Age=[1-9][0-9]*/', 'Max-Age=N', $response->cookieHeader('widget')), "\n";
echo $response->cookieHeader('other'), "\n";
echo $mf('response')->cookie('both', 'v', ['prefix' => 'host', 'partitioned' => true])->cookieHeader('__Host-both'), "\n";

// headers can't be injected
foreach ([['bad name', 'v', []], ['ok', 'v', ['path' => "/; Secure\r\nX: 1"]], ['ok', 'v', ['domain' => 'a b']]] as $arguments) {
    try {
        $mf('response')->cookie($arguments[0], $arguments[1], $arguments[2] + ['partitioned' => true]);
    } catch (InvalidArgumentException $e) {
        echo 'invalid ', "\n";
    }
}
echo json_encode(array_keys($mf('response')->cookie('bad name', 'v')->cookies())), "\n";

// the cookies are sent: partitioned ones with their header
ob_start();
@$mf('response')->cookie('a', '1')->cookie('b', '2', ['partitioned' => true])->send();
ob_end_clean();
echo "sent\n";

?>
--EXPECT--
["theme"] false
false false
theme=dark+%26+light; Expires=Wed, 18 May 2033 03:33:20 GMT; Max-Age=N; Path=/; HttpOnly; SameSite=Lax
NULL
["__Host-sid","__Secure-token"]
__Host-sid=abc; Path=/; Secure; HttpOnly; SameSite=Lax
__Secure-token=x; Path=/api; Domain=example.com; Secure; HttpOnly; SameSite=Lax
forgotten
__Host-sid=deleted; Expires=...; Max-Age=0; Path=/; Secure; HttpOnly; SameSite=Lax
widget=on; Expires=Wed, 18 May 2033 03:33:20 GMT; Max-Age=N; Path=/; Secure; HttpOnly; SameSite=None; Partitioned
other=on; Path=/embed; Domain=example.com; Secure; SameSite=Strict; Partitioned
__Host-both=v; Path=/; Secure; HttpOnly; SameSite=None; Partitioned
invalid 
invalid 
invalid 
["bad name"]
sent
