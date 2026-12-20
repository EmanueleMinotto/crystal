<?php

/**
 * Background jobs stored in the database, processed by a worker.
 *
 * Jobs are identified by a name and receive a payload (an array, stored as
 * JSON), the handlers are registered with `handle()` and a worker, like a
 * command line script run by cron, processes the jobs with `work()`.
 * Failed jobs are retried after a delay and kept after the last attempt.
 * The table (`crystal_jobs` by default) is created on first use.
 */
$deps['queue'] = new class ($deps) {
    /**
     * Dynamic set of dependencies, used to retrieve the database service.
     *
     * @var array
     */
    private $deps;

    /**
     * Handlers, job name => callable.
     *
     * @var callable[]
     */
    private $handlers = [];

    /**
     * Options, see `configure()`.
     *
     * @var array
     */
    private $options = [
        'table' => 'crystal_jobs',
        'tries' => 3,
        'backoff' => 60,
        'retry_after' => 300,
    ];

    /**
     * Whether the table exists.
     *
     * @var bool
     */
    private $ready = false;

    /**
     * @param array $deps Dynamic set of dependencies.
     */
    public function __construct(array &$deps = [])
    {
        $this->deps = &$deps;
    }

    /**
     * Change the options.
     *
     * Options:
     * - table: table of the jobs
     * - tries: attempts before a job is marked as failed
     * - backoff: seconds waited before a new attempt, multiplied by the attempts already made
     * - retry_after: seconds after which a job taken by a worker that never finished it is processed again
     *
     * @throws InvalidArgumentException For unknown options
     */
    public function configure(array $options)
    {
        $unknown = array_diff_key($options, $this->options);

        if (!empty($unknown)) {
            throw new InvalidArgumentException(sprintf('Unknown queue options: %s.', implode(', ', array_keys($unknown))));
        }

        $this->options = $options + $this->options;
        $this->ready = false;
    }

    /**
     * Register the handler of a job, it receives the payload and the job
     * (id, queue, name and attempts) and can throw an exception to fail.
     */
    public function handle(string $job, callable $handler)
    {
        $this->handlers[$job] = $handler;
    }

    /**
     * Add a job to a queue.
     *
     * @param string $job     Name of the job, the one of its handler
     * @param array  $payload Data of the job, it must be encodable as JSON
     * @param int    $delay   Seconds to wait before the job can be processed
     * @param string $queue   Name of the queue
     *
     * @throws InvalidArgumentException When the payload can't be encoded
     *
     * @return string Id of the job
     */
    public function push(string $job, array $payload = [], int $delay = 0, string $queue = 'default'): string
    {
        $encoded = json_encode($payload);

        if (false === $encoded) {
            throw new InvalidArgumentException('The payload of the job can\'t be encoded as JSON: '.json_last_error_msg().'.');
        }

        $this->prepare();

        $now = time();
        $id = sprintf('%010d%06d%s', $now, (int) (fmod(microtime(true), 1) * 1000000), bin2hex(random_bytes(3)));

        $this->service('database')->create($this->options['table'], [
            'id' => $id,
            'queue_name' => $queue,
            'job_name' => $job,
            'payload' => $encoded,
            'attempts' => 0,
            'available_at' => $now + max(0, $delay),
            'created_at' => $now,
        ]);

        return $id;
    }

    /**
     * Process the jobs of a queue that are ready, the oldest first.
     *
     * @param string $queue   Name of the queue
     * @param int    $max     Maximum number of jobs, 0 for no limit
     * @param int    $seconds Seconds after which no new job is taken, 0 for no limit
     *
     * @return int Number of jobs taken, including the ones that failed
     */
    public function work(string $queue = 'default', int $max = 0, int $seconds = 0): int
    {
        $this->prepare();

        $started = time();
        $count = 0;

        while ((0 === $max || $count < $max) && (0 === $seconds || time() - $started < $seconds)) {
            $job = $this->reserve($queue);

            if (is_null($job)) {
                break;
            }

            ++$count;
            $this->process($job);
        }

        return $count;
    }

    /**
     * Number of the jobs of a queue that aren't failed.
     */
    public function size(string $queue = 'default'): int
    {
        $this->prepare();

        $rows = $this->service('database')->query(
            sprintf('SELECT COUNT(*) AS total FROM %s WHERE queue_name = ? AND failed_at IS NULL', $this->table()),
            [$queue]
        );

        return (int) $rows[0]['total'];
    }

    /**
     * Failed jobs, the oldest first, with their `error`.
     *
     * @return array[]
     */
    public function failed(): array
    {
        $this->prepare();

        return $this->service('database')->query(
            sprintf('SELECT * FROM %s WHERE failed_at IS NOT NULL ORDER BY failed_at, id', $this->table())
        );
    }

    /**
     * Put a failed job back in its queue, with no attempts made.
     *
     * @return bool Whether the job was failed
     */
    public function retry(string $id): bool
    {
        $this->prepare();

        $job = $this->service('database')->read($this->options['table'], $id);

        if (is_null($job) || is_null($job['failed_at'])) {
            return false;
        }

        $this->service('database')->query(
            sprintf(
                'UPDATE %s SET failed_at = NULL, error = NULL, attempts = 0, reserved_at = NULL, reservation = NULL, available_at = ? WHERE id = ?',
                $this->table()
            ),
            [time(), $id]
        );

        return true;
    }

    /**
     * Delete a job, failed or not.
     */
    public function forget(string $id)
    {
        $this->prepare();

        $this->service('database')->delete($this->options['table'], $id);
    }

    /**
     * Take the next job of a queue: only one worker can reserve a job.
     *
     * @return array|null
     */
    private function reserve(string $queue)
    {
        $database = $this->service('database');
        $now = time();
        $available = 'failed_at IS NULL AND available_at <= ? AND (reserved_at IS NULL OR reserved_at <= ?)';
        $params = [$now, $now - $this->options['retry_after']];

        // a job that stopped its worker (fatal error, time limit) never reaches the catch of process(): after the last
        // attempt it's failed here, or it would be taken again forever
        $database->query(
            sprintf(
                'UPDATE %s SET failed_at = ?, error = ?, reserved_at = NULL, reservation = NULL WHERE queue_name = ? AND failed_at IS NULL AND attempts >= ? AND reserved_at IS NOT NULL AND reserved_at <= ?',
                $this->table()
            ),
            [$now, 'The worker stopped before the job finished.', $queue, $this->options['tries'], $now - $this->options['retry_after']]
        );

        $rows = $database->query(
            sprintf('SELECT * FROM %s WHERE queue_name = ? AND %s ORDER BY available_at, id LIMIT 1', $this->table(), $available),
            array_merge([$queue], $params)
        );

        if (empty($rows)) {
            return null;
        }

        $job = $rows[0];
        $token = bin2hex(random_bytes(8));

        $database->query(
            sprintf('UPDATE %s SET reserved_at = ?, reservation = ?, attempts = attempts + 1 WHERE id = ? AND %s', $this->table(), $available),
            array_merge([$now, $token, $job['id']], $params)
        );

        $reserved = $database->read($this->options['table'], $job['id']);

        // another worker took it first
        return !is_null($reserved) && $reserved['reservation'] === $token ? $reserved : null;
    }

    /**
     * Run the handler of a reserved job, then delete, release or fail it.
     */
    private function process(array $row)
    {
        $database = $this->service('database');
        $job = [
            'id' => $row['id'],
            'queue' => $row['queue_name'],
            'name' => $row['job_name'],
            'attempts' => (int) $row['attempts'],
        ];

        $missing = !isset($this->handlers[$row['job_name']]);

        try {
            if ($missing) {
                throw new LogicException(sprintf('The job "%s" has no handler, register it with queue->handle().', $row['job_name']));
            }

            call_user_func($this->handlers[$row['job_name']], (array) json_decode($row['payload'], true), $job);
        } catch (Throwable $exception) {
            $final = $job['attempts'] >= $this->options['tries'] || $missing;
            $error = get_class($exception).': '.$exception->getMessage();

            if ($final) {
                $database->query(
                    sprintf('UPDATE %s SET failed_at = ?, error = ?, reserved_at = NULL, reservation = NULL WHERE id = ? AND reservation = ?', $this->table()),
                    [time(), $error, $row['id'], $row['reservation']]
                );
            } else {
                $database->query(
                    sprintf('UPDATE %s SET available_at = ?, error = ?, reserved_at = NULL, reservation = NULL WHERE id = ? AND reservation = ?', $this->table()),
                    [time() + $this->options['backoff'] * $job['attempts'], $error, $row['id'], $row['reservation']]
                );
            }

            $errors = $this->deps['errors'] ?? null;

            if (is_object($errors) && method_exists($errors, 'report')) {
                $errors->report($exception);
            }

            return;
        }

        // only the worker holding the reservation deletes the job: after `retry_after` another one may have taken it
        $database->query(
            sprintf('DELETE FROM %s WHERE id = ? AND reservation = ?', $this->table()),
            [$row['id'], $row['reservation']]
        );
    }

    /**
     * Quoted name of the table.
     */
    private function table(): string
    {
        return $this->service('database')->quoteIdentifier($this->options['table']);
    }

    /**
     * Create the table when it doesn't exist.
     */
    private function prepare()
    {
        if ($this->ready) {
            return;
        }

        $database = $this->service('database');

        $database->query(
            sprintf(
                'CREATE TABLE IF NOT EXISTS %s ('
                .'id VARCHAR(40) NOT NULL PRIMARY KEY,'
                .'queue_name VARCHAR(64) NOT NULL,'
                .'job_name VARCHAR(190) NOT NULL,'
                // TEXT is limited to 64KB in MySQL
                .'payload %s NOT NULL,'
                .'attempts INT NOT NULL DEFAULT 0,'
                .'available_at INT NOT NULL,'
                .'reserved_at INT DEFAULT NULL,'
                .'reservation VARCHAR(32) DEFAULT NULL,'
                .'failed_at INT DEFAULT NULL,'
                .'error TEXT DEFAULT NULL,'
                .'created_at INT NOT NULL'
                .')',
                $this->table(),
                'mysql' === $database->driver() ? 'LONGTEXT' : 'TEXT'
            )
        );

        $this->ready = true;
    }

    /**
     * Retrieve a service, it can be replaced at runtime.
     *
     * @return object
     */
    private function service(string $name)
    {
        $service = $this->deps[$name];

        return is_callable($service)
            ? call_user_func($service)
            : $service;
    }
};
