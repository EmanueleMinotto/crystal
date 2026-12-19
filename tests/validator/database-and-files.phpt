--TEST--
Validation rules using the database and uploaded files
--SKIPIF--
<?php

if (!extension_loaded('pdo_sqlite')) {
    die('Skip: pdo_sqlite is required');
}

?>
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    $pdo = new PDO('sqlite::memory:');
    $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, email TEXT, uuid TEXT)');
    $pdo->exec("INSERT INTO users (id, email, uuid) VALUES (1, 'alice@example.com', 'a'), (2, 'bob@example.com', 'b')");
    $mf('database')::setPdo($pdo);

    $validator = $mf('validator');
    $show = function ($data, $rules) use ($validator) {
        $errors = $validator->check($data, $rules);

        echo $errors ? json_encode($errors) : 'ok', "\n";
    };

    // unique: the table and the column, the row being updated is ignored
    $show(['email' => 'carol@example.com'], ['email' => ['unique' => ['users', 'email']]]);
    $show(['email' => 'alice@example.com'], ['email' => ['unique' => ['users', 'email']]]);
    $show(['email' => 'alice@example.com'], ['email' => ['unique' => ['users', 'email', 1]]]);
    $show(['email' => 'alice@example.com'], ['email' => ['unique' => ['users', 'email', 2]]]);
    $show(['email' => 'alice@example.com'], ['email' => ['unique' => ['users', 'email', 'a', 'uuid']]]);
    $show(['email' => 'alice@example.com'], ['email' => ['unique' => 'users']]);
    $show(['email' => ['alice@example.com']], ['email' => ['unique' => 'users']]);
    $show([], ['email' => ['unique' => 'users']]);
    $show(['email' => "x' OR '1'='1"], ['email' => ['unique' => 'users']]);

    // exists
    $show(['user_id' => 2], ['user_id' => ['exists' => ['users', 'id']]]);
    $show(['user_id' => 3], ['user_id' => ['exists' => ['users', 'id']]]);
    $show(['email' => 'bob@example.com'], ['email' => ['exists' => 'users']]);
    $show(['email' => 'nobody@example.com'], ['email' => ['exists' => 'users'], 'x' => ['required']]);

    // custom messages
    echo json_encode($validator->check(['email' => 'alice@example.com'], ['email' => ['unique' => 'users']], ['email.unique' => 'Taken!'])), "\n";

    try {
        $validator->check(['email' => 'a@example.com'], ['email' => ['unique' => []]]);
    } catch (InvalidArgumentException $e) {
        echo $e->getMessage(), "\n";
    }

    // files
    $path = sys_get_temp_dir().'/crystal-validator-file.txt';
    file_put_contents($path, 'Hello');
    $file = ['name' => 'hello.txt', 'type' => 'text/plain', 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => 5];
    $none = ['name' => '', 'type' => '', 'tmp_name' => '', 'error' => UPLOAD_ERR_NO_FILE, 'size' => 0];

    $show(['doc' => $file], ['doc' => ['required', 'file']]);
    $show(['doc' => $file], ['doc' => ['file' => ['max_size' => 3]]]);
    $show(['doc' => $file], ['doc' => ['file' => ['extensions' => ['png']]]]);
    $show(['doc' => $file], ['doc' => ['file' => ['extensions' => ['txt'], 'types' => ['text/*']]]]);
    $show(['doc' => $none], ['doc' => ['required', 'file']]);
    $show(['doc' => $none], ['doc' => ['file']]);
    $show(['doc' => 'not a file'], ['doc' => ['file']]);
    $show([], ['doc' => ['file']]);

    // the request validates the files of the fields having the file rule only
    $_FILES = ['doc' => $file, 'other' => $file];
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = ['title' => 'Report'];
    $request = $mf('request');
    echo json_encode(array_keys($request->validate(['title' => ['required'], 'doc' => ['required', 'file' => ['max_size' => 100]]]))), "\n";

    $_FILES = ['doc' => $none];

    try {
        $request->validate(['doc' => ['required', 'file']]);
    } catch (RuntimeException $e) {
        echo $e->getStatusCode(), ' ', json_encode($e->getErrors()), "\n";
    }

    // without the rule files are ignored, like before
    $_FILES = ['doc' => $file];

    try {
        $request->validate(['doc' => ['required']]);
    } catch (RuntimeException $e) {
        echo $e->getStatusCode(), "\n";
    }

    unlink($path);
});

?>
--EXPECT--
ok
{"email":["The email has already been taken."]}
ok
{"email":["The email has already been taken."]}
ok
{"email":["The email has already been taken."]}
{"email":["The email has already been taken."]}
ok
ok
ok
{"user_id":["The selected user id is invalid."]}
ok
{"email":["The selected email is invalid."],"x":["The x field is required."]}
{"email":["Taken!"]}
The "unique" rule of the "email" field needs a table.
ok
{"doc":["The file is too large."]}
{"doc":["This type of file is not allowed."]}
ok
{"doc":["The doc field is required."]}
ok
{"doc":["No file was uploaded."]}
ok
["title","doc"]
422 {"doc":["The doc field is required."]}
422
