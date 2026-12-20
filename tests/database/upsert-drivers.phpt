--TEST--
Upsert SQL of each database
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

// a connection that only reports the SQL: the drivers can't be installed here
class RecordingPdo extends PDO
{
    public $driver;

    #[\ReturnTypeWillChange]
    public function getAttribute($attribute)
    {
        return PDO::ATTR_DRIVER_NAME === $attribute ? $this->driver : parent::getAttribute($attribute);
    }

    #[\ReturnTypeWillChange]
    public function prepare($query, $options = [])
    {
        echo $query, "\n";

        throw new RuntimeException('recorded');
    }
}

$mf(function () use ($mf) {
    foreach (['mysql', 'pgsql', 'oci'] as $driver) {
        $pdo = new RecordingPdo('sqlite::memory:');
        $pdo->driver = $driver;
        $database = $mf('database');
        $database::setPdo($pdo);

        foreach ([null, ['total'], []] as $update) {
            try {
                $database->upsert('counters', ['name' => 'visits', 'total' => 1], ['name'], $update);
            } catch (RuntimeException $e) {
            } catch (LogicException $e) {
                echo $e->getMessage(), "\n";
            }
        }
    }
});

?>
--EXPECT--
INSERT INTO `counters` (`name`, `total`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `total` = VALUES(`total`)
INSERT INTO `counters` (`name`, `total`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `total` = VALUES(`total`)
INSERT INTO `counters` (`name`, `total`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `name` = `name`
INSERT INTO "counters" ("name", "total") VALUES (?, ?) ON CONFLICT ("name") DO UPDATE SET "total" = excluded."total"
INSERT INTO "counters" ("name", "total") VALUES (?, ?) ON CONFLICT ("name") DO UPDATE SET "total" = excluded."total"
INSERT INTO "counters" ("name", "total") VALUES (?, ?) ON CONFLICT ("name") DO NOTHING
upsert() supports MySQL, MariaDB, PostgreSQL and SQLite.
upsert() supports MySQL, MariaDB, PostgreSQL and SQLite.
upsert() supports MySQL, MariaDB, PostgreSQL and SQLite.
