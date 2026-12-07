--TEST--
Column names are never used as placeholders, empty values are rejected, transactions can be nested.
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    $db = $mf('database');
    $pdo = new PDO('sqlite::memory:');

    $db::setPdo($pdo);

    $db->query('CREATE TABLE crystal_test (id INTEGER PRIMARY KEY, name TEXT NOT NULL)');
    $db->create('crystal_test', ['id' => 1, 'name' => 'test']);

    // a column name from a request isn't SQL: it's quoted, so the query fails on the missing column
    foreach (['name) ; DROP TABLE crystal_test; --', 'a b', 'user.name'] as $column) {
        try {
            $db->create('crystal_test', [$column => 'x']);
        } catch (PDOException $e) {
            echo "create failed\n";
        }

        try {
            $db->update('crystal_test', [$column => 'x'], 1);
        } catch (PDOException $e) {
            echo "update failed\n";
        }
    }

    echo count($db->query('SELECT * FROM crystal_test')), " row\n";

    // update with the named conditions
    $db->update('crystal_test', ['name' => 'changed'], ['id' => 1]);
    echo $db->read('crystal_test', 1)['name'], "\n";

    foreach (['create', 'update'] as $method) {
        try {
            $method === 'create' ? $db->create('crystal_test', []) : $db->update('crystal_test', [], 1);
        } catch (InvalidArgumentException $e) {
            echo $e->getMessage(), "\n";
        }
    }

    // nested: the inner callback is part of the outer transaction
    try {
        $db->transactional(function () use ($db) {
            $db->transactional(function () use ($db) {
                $db->create('crystal_test', ['id' => 2, 'name' => 'inner']);
            });

            echo $db->inTransaction() ? "still in transaction\n" : "closed\n";

            throw new RuntimeException('outer failed');
        });
    } catch (RuntimeException $e) {
        echo $e->getMessage(), "\n";
    }

    echo $db->read('crystal_test', 2) ? "inner row kept\n" : "inner row rolled back\n";

    // the transaction already closed by the callback doesn't hide its exception
    try {
        $db->transactional(function () use ($db) {
            $db->commit();

            throw new RuntimeException('real error');
        });
    } catch (Throwable $e) {
        echo $e->getMessage(), "\n";
    }
});

?>
--EXPECT--
create failed
update failed
create failed
update failed
create failed
update failed
1 row
changed
No values to create the row with.
No values to update the rows with.
still in transaction
outer failed
inner row rolled back
real error
