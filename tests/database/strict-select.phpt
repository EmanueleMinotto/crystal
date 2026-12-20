--TEST--
Database: strictSelect() refuses fields, order and limit that aren't plain
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$db = $mf('database');
$db::setPdo(new PDO('sqlite::memory:'));
$db->query('CREATE TABLE posts (id INTEGER PRIMARY KEY, title TEXT)');
$db->create('posts', ['title' => 'b']);
$db->create('posts', ['title' => 'a']);

// raw SQL by default: the comment removes the limit
echo count($db->select('posts', 'id', null, 'title DESC; --', 1)), "\n";

$db::strictSelect();

$try = function ($fields, $order, $limit) use ($db) {
    try {
        return json_encode($db->select('posts', $fields, null, $order, $limit));
    } catch (InvalidArgumentException $e) {
        return $e->getMessage();
    }
};

echo $try(['id', 'title'], 'title DESC, id', '1 OFFSET 1'), "\n";
echo $try('*', null, null), "\n";
echo $try('id', 'title; DROP TABLE posts', null), "\n";
echo $try('id', null, '1; DROP TABLE posts'), "\n";
echo $try('id, (SELECT 1)', null, null), "\n";
echo $try(['id', 'title)'], null, null), "\n";

$db::strictSelect(false);
echo $try('id', 'title DESC', 1), "\n";

?>
--EXPECT--
2
[{"id":"2","title":"a"}]
[{"id":"1","title":"b"},{"id":"2","title":"a"}]
The order of select() must be column names with ASC or DESC.
The limit of select() must be a number.
The fields of select() must be column names.
The fields of select() must be column names.
[{"id":"1"}]
