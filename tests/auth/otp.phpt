--TEST--
One-time passwords: HOTP and TOTP
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$auth = $mf('auth');

// Base32 of the ASCII secrets of the RFCs
$base32 = function ($data) {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split($data) as $char) {
        $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 5) as $chunk) {
        $out .= $alphabet[bindec(str_pad($chunk, 5, '0'))];
    }

    return $out;
};

$sha1 = $base32('12345678901234567890');
$sha256 = $base32('12345678901234567890123456789012');
$sha512 = $base32('1234567890123456789012345678901234567890123456789012345678901234');
echo $sha1, "\n";

// RFC 4226, appendix D
$codes = [];
foreach (range(0, 9) as $counter) {
    $codes[] = $auth->hotp($sha1, $counter);
}
echo implode(' ', $codes), "\n";

// RFC 6238, appendix B: 8 digits, the three algorithms
foreach ([59, 1111111109, 1111111111, 1234567890, 2000000000, 20000000000] as $time) {
    echo $time, ': ';
    echo $auth->totp($sha1, ['time' => $time, 'digits' => 8]), ' ';
    echo $auth->totp($sha256, ['time' => $time, 'digits' => 8, 'algorithm' => 'SHA256']), ' ';
    echo $auth->totp($sha512, ['time' => $time, 'digits' => 8, 'algorithm' => 'sha512']), "\n";
}

// 6 digits, with the leading zeros, the other formats of the secret
echo $auth->totp($sha1, ['time' => 59]), ' ', $auth->totp($sha1, ['time' => 1111111109]), "\n";
echo $auth->totp(strtolower(chunk_split($sha1, 4, ' ')).'====', ['time' => 59]), ' ', $auth->totp('gezd-gnbv-gy3t-qojq-gezd-gnbv-gy3t-qojq', ['time' => 59]), "\n";
echo strlen($auth->totp($sha1)), ' ', strlen($auth->totp($sha1, ['digits' => 5])), ' ', strlen($auth->totp($sha1, ['digits' => 12])), "\n";

// periods
echo $auth->totp($sha1, ['time' => 3600, 'period' => 60]) === $auth->hotp($sha1, 60) ? 'period ok' : 'period ko', "\n";

// verification: the window tolerates the clocks
$time = 1111111109;
$code = $auth->totp($sha1, ['time' => $time]);
$v = function ($code, $options = []) use ($auth, $sha1, $time) {
    return var_export($auth->verifyTotp($sha1, $code, ['time' => $time] + $options), true);
};
echo $v($code), ' ', $v(substr($code, 0, 3).' '.substr($code, 3)), ' ';
echo $v($auth->totp($sha1, ['time' => $time - 30])), ' ', $v($auth->totp($sha1, ['time' => $time + 30])), ' ';
echo $v($auth->totp($sha1, ['time' => $time - 60])), ' ', $v($auth->totp($sha1, ['time' => $time - 60]), ['window' => 2]), ' ';
echo $v($auth->totp($sha1, ['time' => $time - 30]), ['window' => 0]), "\n";

// wrong codes
echo $v('000000'), ' ', $v(''), ' ', $v('12345'), ' ', $v('1234567'), ' ', $v('abcdef'), ' ';
echo $v($auth->totp($sha1, ['time' => $time, 'digits' => 8], ['digits' => 8])), "\n";
echo var_export($auth->verifyTotp($sha1, $auth->totp($sha1, ['time' => $time, 'digits' => 8]), ['time' => $time, 'digits' => 8]), true), "\n";

// replay: the step of the accepted code
$step = null;
var_dump($auth->verifyTotp($sha1, $code, ['time' => $time], $step), $step);
var_dump($auth->verifyTotp($sha1, $code, ['time' => $time, 'after' => $step]));
var_dump($auth->verifyTotp($sha1, $auth->totp($sha1, ['time' => $time + 30]), ['time' => $time, 'after' => $step]));

// secrets
$secret = $auth->generateSecret();
echo strlen($secret), ' ', preg_match('/^[A-Z2-7]+$/', $secret), ' ', strlen($auth->generateSecret(32)), ' ', strlen($auth->generateSecret(1)), ' ';
var_dump($secret !== $auth->generateSecret(), strlen($auth->totp($secret)));

// the address of the QR code
echo $auth->totpUri('abcd efgh', 'user@example.com', 'My App'), "\n";
echo $auth->totpUri($sha1, 'john', '', ['algorithm' => 'sha256', 'digits' => 8, 'period' => 60]), "\n";

// invalid values
foreach ([
    function () use ($auth) { return $auth->totp('not base32!'); },
    function () use ($auth) { return $auth->totp(''); },
    function () use ($auth, $sha1) { return $auth->totp($sha1, ['algorithm' => 'md5']); },
] as $call) {
    try {
        $call();
    } catch (InvalidArgumentException $e) {
        echo $e->getMessage(), "\n";
    }
}

?>
--EXPECT--
GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ
755224 287082 359152 969429 338314 254676 287922 162583 399871 520489
59: 94287082 46119246 90693936
1111111109: 07081804 68084774 25091201
1111111111: 14050471 67062674 99943326
1234567890: 89005924 91819424 93441116
2000000000: 69279037 90698825 38618901
20000000000: 65353130 77737706 47863826
287082 081804
287082 287082
6 6 8
period ok
true true true true false true false
false false false false false false
true
bool(true)
int(37037036)
bool(false)
bool(true)
32 1 52 16 bool(true)
int(6)
otpauth://totp/My%20App:user%40example.com?secret=ABCDEFGH&issuer=My%20App
otpauth://totp/john?secret=GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ&algorithm=SHA256&digits=8&period=60
The secret of the one-time passwords must be a Base32 string.
The secret of the one-time passwords must be a Base32 string.
The algorithm of the one-time passwords must be sha1, sha256 or sha512.
