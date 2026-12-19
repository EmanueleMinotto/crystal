--TEST--
Validation rules: uuid and ulid
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$validator = $mf('validator');
$ids = $mf('ids');

$check = function ($rules, $value) use ($validator) {
    $errors = $validator->check(['id' => $value], ['id' => $rules]);

    return empty($errors) ? 'ok' : $errors['id'][0];
};

echo $check(['uuid'], $ids->uuid4()), ' ', $check(['uuid'], $ids->uuid7()), ' ', $check(['ulid'], $ids->ulid()), "\n";
echo $check(['uuid'], 'nope'), "\n";
echo $check(['ulid'], 'nope'), "\n";

// the version
echo $check(['uuid' => 4], $ids->uuid4()), ' ', $check(['uuid' => 4], $ids->uuid7()), ' ', $check(['uuid' => [4, 7]], $ids->uuid7()), ' ', $check(['uuid' => 7], $ids->uuid4()), "\n";

// empty values are valid unless required, the other types aren't
echo $check(['uuid'], ''), ' ', $check(['ulid'], null), ' ', $check(['uuid', 'required'], ''), ' ', $check(['uuid'], 5), ' ', $check(['ulid'], ['01ARZ3NDEKTSV4RRFFQ69G5FAV']), "\n";

// the messages can be changed
echo $validator->check(['id' => 'x'], ['id' => ['uuid']], ['id.uuid' => 'Not an identifier.'])['id'][0], "\n";

// nested
$errors = $validator->check(['items' => [['id' => $ids->uuid4()], ['id' => 'x']]], ['items.*.id' => ['required', 'uuid']]);
echo json_encode($errors), "\n";

?>
--EXPECT--
ok ok ok
The id field must be a valid UUID.
The id field must be a valid ULID.
ok The id field must be a valid UUID. ok The id field must be a valid UUID.
ok ok The id field is required. The id field must be a valid UUID. The id field must be a valid ULID.
Not an identifier.
{"items.1.id":["The items.1.id field must be a valid UUID."]}
