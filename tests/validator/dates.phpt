--TEST--
Validation rules: datetime, timezone, before and after
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

date_default_timezone_set('UTC');

$validator = $mf('validator');

$check = function ($rules, $value, array $data = []) use ($validator) {
    $errors = $validator->check(['date' => $value] + $data, ['date' => $rules]);

    return empty($errors) ? 'ok' : $errors['date'][0];
};

// RFC 3339 dates and times
foreach ([
    '2026-10-25T14:30:00Z',
    '2026-10-25t14:30:00z',
    '2026-10-25T14:30:00+02:00',
    '2026-10-25T14:30:00.123456-05:30',
    '2026-12-31T23:59:60Z',
    '2024-02-29T00:00:00Z',
] as $value) {
    echo $check(['datetime'], $value) === 'ok' ? '1' : '0';
}
echo "\n";
foreach ([
    '2026-10-25',
    '2026-10-25 14:30:00Z',
    '2026-10-25T14:30:00',
    '2026-10-25T14:30Z',
    '2026-10-25T14:30:00+0200',
    '2026-10-25T14:30:00.Z',
    '2026-13-25T14:30:00Z',
    '2026-02-30T14:30:00Z',
    '2025-02-29T00:00:00Z',
    '2026-10-25T24:00:00Z',
    '2026-10-25T14:60:00Z',
    '2026-10-25T14:30:61Z',
    '2026-10-25T14:30:00+24:00',
    '2026-10-25T14:30:00+02:60',
    "2026-10-25T14:30:00Z\n",
    'tomorrow',
    1700000000,
    ['2026-10-25T14:30:00Z'],
] as $value) {
    echo $check(['datetime'], $value) === 'ok' ? '1' : '0';
}
echo "\n", $check(['datetime'], 'x'), "\n";

// time zones
foreach (['UTC', 'Europe/Rome', 'America/Argentina/Buenos_Aires', 'Asia/Kolkata'] as $value) {
    echo $check(['timezone'], $value) === 'ok' ? '1' : '0';
}
foreach (['Europe/Atlantis', 'europe/rome', 'CEST', '+02:00', 'Rome', 5, null] as $value) {
    echo $check(['timezone'], $value) === 'ok' ? '1' : '0';
}
echo "\n", $check(['timezone'], 'x'), "\n";

// before and after a date
echo $check(['before' => '2026-10-25'], '2026-10-24'), ' ', $check(['before' => '2026-10-25'], '2026-10-25'), ' ', $check(['before_or_equal' => '2026-10-25'], '2026-10-25'), ' ', $check(['before_or_equal' => '2026-10-25'], '2026-10-26'), "\n";
echo $check(['after' => '2026-10-25'], '2026-10-26'), ' ', $check(['after' => '2026-10-25'], '2026-10-25'), ' ', $check(['after_or_equal' => '2026-10-25'], '2026-10-25'), ' ', $check(['after_or_equal' => '2026-10-25'], '2026-10-24'), "\n";
echo $check(['after' => 'tomorrow'], date('Y-m-d', time() + 2 * 86400)), ' ', $check(['before' => 'now'], '2000-01-01'), ' ', $check(['after' => '2026-10-25T14:30:00+02:00'], '2026-10-25T12:30:01Z'), ' ', $check(['after' => '2026-10-25T14:30:00+02:00'], '2026-10-25T12:30:00Z'), "\n";

// other values aren't dates
echo $check(['after' => '2000-01-01'], 'not a date'), ' ', $check(['before' => '2000-01-01'], 5), "\n";

// another field
$data = ['start' => '2026-10-01'];
echo $check(['after' => 'start'], '2026-10-02', $data), ' ', $check(['after' => 'start'], '2026-09-30', $data), ' ', $check(['after_or_equal' => 'start'], '2026-10-01', $data), "\n";
echo $check(['after' => 'start'], '2026-10-02', ['start' => 'not a date']), ' ', $check(['after' => 'start'], '2026-10-02', ['start' => null]), ' ', $check(['after' => 'start'], '2026-10-02', []) , "\n";

// the messages
echo $check(['before' => 'start'], '2026-10-02', $data), ' ', $check(['after_or_equal' => '2026-10-01'], '2026-09-01'), "\n";

// invalid parameters
foreach ([['after' => 'not a date'], ['before' => 5], ['after' => ['2026-10-01']]] as $rules) {
    try {
        $check($rules, '2026-10-01');
    } catch (InvalidArgumentException $e) {
        echo $e->getMessage(), "\n";
    }
}

?>
--EXPECT--
111111
000000000000000000
The date field must be a valid date and time, like 2026-10-25T14:30:00Z.
11110000001
The date field must be a valid time zone.
ok The date field must be a date before 2026-10-25. ok The date field must be a date before or equal to 2026-10-25.
ok The date field must be a date after 2026-10-25. ok The date field must be a date after or equal to 2026-10-25.
ok ok ok The date field must be a date after 2026-10-25T14:30:00+02:00.
The date field must be a date after 2000-01-01. The date field must be a date before 2000-01-01.
ok The date field must be a date after start. ok
ok ok ok
The date field must be a date before start. The date field must be a date after or equal to 2026-10-01.
The "after" rule needs a date or the name of a field, "not a date" given.
The "before" rule needs a date or the name of a field, "5" given.
The "after" rule needs a date or the name of a field, "array" given.
