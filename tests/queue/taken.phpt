--TEST--
Queue: the worker goes on when another one takes the job first
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    $database = $mf('database');
    $database::setPdo(new PDO('sqlite::memory:'));

    $queue = $mf('queue');
    $queue->handle('job', function (array $payload) {
        echo $payload['n'], "\n";
    });
    $queue->push('job', ['n' => 1]);
    $queue->push('job', ['n' => 2]);

    // another worker takes the job just after it's selected
    $mf('database', new class ($database) {
        private $database;
        private $taken = false;

        public function __construct($database)
        {
            $this->database = $database;
        }

        public function query($sql, array $params = [])
        {
            $rows = $this->database->query($sql, $params);

            if (!$this->taken && 0 === strpos($sql, 'SELECT *') && $rows) {
                $this->taken = true;
                $this->database->update('crystal_jobs', ['reserved_at' => time(), 'reservation' => 'other'], $rows[0]['id']);
            }

            return $rows;
        }

        public function __call($name, array $arguments)
        {
            return $this->database->$name(...$arguments);
        }
    });

    var_dump($queue->work());
});

?>
--EXPECTF--
%d
int(1)
