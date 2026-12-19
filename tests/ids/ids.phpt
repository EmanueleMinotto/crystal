--TEST--
Identifiers: UUID versions 4 and 7, ULID
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$ids = $mf('ids');

// UUID version 4
$uuid4 = $ids->uuid4();
echo preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $uuid4), ' ';
echo var_export($ids->isUuid($uuid4, 4), true), ' ', var_export($ids->isUuid($uuid4, 7), true), ' ', var_export(count(array_unique(array_map(function () use ($ids) { return $ids->uuid4(); }, range(1, 200)))) === 200, true), "\n";

// UUID version 7: the time, in order
$before = (int) floor(microtime(true) * 1000);
$uuid7 = $ids->uuid7();
$after = (int) floor(microtime(true) * 1000);
echo preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $uuid7), ' ';
echo var_export($ids->time($uuid7) >= $before && $ids->time($uuid7) <= $after + 1, true), ' ';

$list = array_map(function () use ($ids) { return $ids->uuid7(); }, range(1, 5000));
$sorted = $list;
sort($sorted, SORT_STRING);
echo var_export($list === $sorted, true), ' ', var_export(count(array_unique($list)) === 5000, true), "\n";

// ULID
$ulid = $ids->ulid();
echo strlen($ulid), ' ', preg_match('/^[0-7][0-9A-HJKMNP-TV-Z]{25}$/', $ulid), ' ';
$before = (int) floor(microtime(true) * 1000);
$ulid = $ids->ulid();
echo var_export($ids->time($ulid) >= $before && $ids->time($ulid) <= $before + 5, true), ' ';

$list = array_map(function () use ($ids) { return $ids->ulid(); }, range(1, 5000));
$sorted = $list;
sort($sorted, SORT_STRING);
echo var_export($list === $sorted, true), ' ', var_export(count(array_unique($list)) === 5000, true), "\n";

// validation
$valid = [
    '123e4567-e89b-12d3-a456-426614174000',
    '123E4567-E89B-42D3-A456-426614174000',
    '01890a5d-ac96-774b-bcce-b302099a8057',
    '00000000-0000-0000-0000-000000000000',
    'ffffffff-ffff-ffff-ffff-ffffffffffff',
];
foreach ($valid as $value) {
    echo var_export($ids->isUuid($value), true), ' ';
}
echo "\n";

$invalid = [
    '123e4567-e89b-02d3-a456-426614174000', // version 0
    '123e4567-e89b-92d3-a456-426614174000', // version 9
    '123e4567-e89b-12d3-c456-426614174000', // variant
    '123e4567e89b12d3a456426614174000',
    '123e4567-e89b-12d3-a456-42661417400',
    '123e4567-e89b-12d3-a456-4266141740000',
    "123e4567-e89b-12d3-a456-426614174000\n",
    '{123e4567-e89b-12d3-a456-426614174000}',
    'g23e4567-e89b-12d3-a456-426614174000',
    '',
    null,
    123,
    ['123e4567-e89b-12d3-a456-426614174000'],
];
foreach ($invalid as $value) {
    echo var_export($ids->isUuid($value), true) === 'false' ? '0' : '1';
}
echo "\n";

// the versions
echo var_export($ids->isUuid('123e4567-e89b-12d3-a456-426614174000', 1), true), ' ';
echo var_export($ids->isUuid('123e4567-e89b-12d3-a456-426614174000', [4, 7]), true), ' ';
echo var_export($ids->isUuid('123e4567-e89b-12d3-a456-426614174000', [4, 1]), true), ' ';
echo var_export($ids->isUuid('00000000-0000-0000-0000-000000000000', 4), true), "\n";

foreach (['01ARZ3NDEKTSV4RRFFQ69G5FAV', '01arz3ndektsv4rrffq69g5fav', '7ZZZZZZZZZZZZZZZZZZZZZZZZZ', '00000000000000000000000000'] as $value) {
    echo var_export($ids->isUlid($value), true), ' ';
}
echo "\n";
foreach (['8ZZZZZZZZZZZZZZZZZZZZZZZZZ', '01ARZ3NDEKTSV4RRFFQ69G5FA', '01ARZ3NDEKTSV4RRFFQ69G5FAVV', '01ARZ3NDEKTSV4RRFFQ69G5FAU', '01ARZ3NDEKTSV4RRFFQ69G5FAI', '01ARZ3NDEKTSV4RRFFQ69G5FAL', '01ARZ3NDEKTSV4RRFFQ69G5FAO', "01ARZ3NDEKTSV4RRFFQ69G5FAV\n", null, 1] as $value) {
    echo var_export($ids->isUlid($value), true) === 'false' ? '0' : '1';
}
echo "\n";

// the time of known identifiers
var_dump($ids->time('01ARZ3NDEKTSV4RRFFQ69G5FAV'), $ids->time('01890a5d-ac96-774b-bcce-b302099a8057'), $ids->time($uuid4), $ids->time('nope'));

?>
--EXPECT--
1 true false true
1 true true true
26 1 true true true
true true true true true 
0000000000000
true false true false
true true true true 
0000000000
int(1469922850259)
int(1688096058518)
NULL
NULL
