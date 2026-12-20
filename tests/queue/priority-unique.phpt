--TEST--
Queue: priorities, unique jobs, many jobs, tries and backoff of a job
--SKIPIF--
<?php

if (!extension_loaded('pdo_sqlite')) {
    die('Skip: pdo_sqlite is required');
}

?>
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

// adds a job just before the insert of the same one
class RacingPdo extends PDO
{
    public $race;

    #[\ReturnTypeWillChange]
    public function prepare($query, $options = [])
    {
        if ($this->race && 0 === strpos($query, 'INSERT INTO `crystal_jobs`')) {
            $id = $this->race;
            $this->race = null;
            $this->exec("INSERT INTO crystal_jobs (id, queue_name, job_name, payload, attempts, available_at, created_at) VALUES ('$id', 'default', 'winner', '[]', 0, 0, 0)");
        }

        return parent::prepare($query, $options);
    }
}

$mf(function () use ($mf) {
    $pdo = new RacingPdo('sqlite::memory:');
    $mf('database')::setPdo($pdo);

    $queue = $mf('queue');
    $queue->configure(['tries' => 2, 'backoff' => 0]);
    $queue->handle('say', function ($payload) {
        echo $payload['text'], "\n";
    });
    $queue->handle('flaky', function ($payload, $job) {
        echo 'flaky ', $job['attempts'], "\n";

        throw new RuntimeException('no');
    }, ['tries' => 4, 'backoff' => [0, 0, 0]]);

    // a queue earlier in the list is always served first
    $queue->push('say', ['text' => 'low 1'], 0, 'low');
    $queue->push('say', ['text' => 'high 1'], 0, 'high');
    $queue->push('say', ['text' => 'low 2'], 0, 'low');
    $queue->push('say', ['text' => 'high 2'], 0, 'high');
    echo $queue->work(['high', 'low']), "\n";
    echo $queue->work(['high', 'low']), "\n";

    // unique: the same job once, until it's done
    $a = $queue->pushUnique('say', ['text' => 'once']);
    $b = $queue->pushUnique('say', ['text' => 'once']);
    $c = $queue->pushUnique('say', ['text' => 'other']);
    $d = $queue->pushUnique('say', ['text' => 'once'], 0, 'another');
    var_dump($a === $b, $a === $c, $a === $d, strlen($a), $queue->size(), $queue->size('another'));
    echo $queue->work(), "\n";
    $queue->pushUnique('say', ['text' => 'once']);
    echo $queue->work(), "\n";

    // many jobs
    $ids = $queue->pushMany([['say', ['text' => 'm1']], ['say', ['text' => 'm2'], 3600], ['say', ['text' => 'm3']]], 'many');
    var_dump(count($ids), $queue->size('many'));
    $queue->work('many');

    try {
        $queue->pushMany([['say', ['text' => 'rolled back']], ['say', ['bad' => "\xB1\x31"]]], 'rolled');
    } catch (InvalidArgumentException $e) {
        echo 'rolled back: ', $queue->size('rolled'), "\n";
    }

    // the tries of the job, not the global ones
    $queue->push('flaky');
    echo $queue->work(), "\n";
    echo $queue->failed()[0]['error'], "\n";

    // a stalled job is failed after its own tries
    $id = $queue->push('flaky', [], 0, 'stalled');
    $mf('database')->query('UPDATE crystal_jobs SET reserved_at = ?, reservation = ?, attempts = 3 WHERE id = ?', [time() - 1000, 'x', $id]);
    echo $queue->work('stalled'), "\n";
    echo $queue->work('stalled'), "\n";

    try {
        $queue->handle('x', 'strlen', ['colour' => 'red']);
    } catch (InvalidArgumentException $e) {
        echo $e->getMessage(), "\n";
    }

    // another process adds the same job in the meantime: its id is returned, other errors aren't hidden
    $racy = 'u'.substr(sha1(json_encode(['default', 'racy', '[]'])), 0, 39);
    $pdo->race = $racy;
    var_dump($queue->pushUnique('racy') === $racy, $mf('database')->read('crystal_jobs', $racy)['job_name']);
    $pdo->exec("CREATE TRIGGER broken BEFORE INSERT ON crystal_jobs WHEN NEW.job_name = 'broken' BEGIN SELECT RAISE(ABORT, 'broken'); END");

    try {
        $queue->pushUnique('broken');
    } catch (PDOException $e) {
        echo 'rethrown', "\n";
    }

});

?>
--EXPECT--
high 1
high 2
low 1
low 2
4
0
bool(true)
bool(false)
bool(false)
int(40)
int(2)
int(1)
other
once
2
once
1
int(3)
int(3)
m1
m3
rolled back: 0
flaky 1
flaky 2
flaky 3
flaky 4
4
RuntimeException: no
flaky 4
1
0
Unknown job options: colour.
bool(true)
string(6) "winner"
rethrown
