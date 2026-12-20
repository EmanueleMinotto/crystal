<?php

/**
 * Recurring tasks, run by a command line script that cron starts every minute.
 *
 * Tasks are registered with a cron expression of five fields (minute, hour,
 * day of the month, month, day of the week), each one a `*`, a number, a
 * range (`1-5`), a list (`1,15`) or a step (`*` + `/10`, `0-30/10`), or one of
 * the aliases `@hourly`, `@daily`, `@weekly`, `@monthly` and `@yearly`.
 * Times are in the default timezone of PHP, see `date_default_timezone_set()`.
 *
 * @link https://en.wikipedia.org/wiki/Cron#Overview
 */
$deps['scheduler'] = new class ($deps) {
    /**
     * Dynamic set of dependencies, used to report the exceptions of the tasks.
     *
     * @var array
     */
    private $deps;

    /**
     * Tasks, name => ['callback' => callable, 'expression' => string].
     *
     * @var array
     */
    private $tasks = [];

    /**
     * Expressions of the aliases.
     *
     * @var string[]
     */
    private $aliases = [
        '@hourly' => '0 * * * *',
        '@daily' => '0 0 * * *',
        '@weekly' => '0 0 * * 0',
        '@monthly' => '0 0 1 * *',
        '@yearly' => '0 0 1 1 *',
    ];

    /**
     * @param array $deps Dynamic set of dependencies.
     */
    public function __construct(array &$deps = [])
    {
        $this->deps = &$deps;
    }

    /**
     * Register a task.
     *
     * @param string   $name       Unique name of the task
     * @param string   $expression Cron expression or alias
     * @param callable $callback   Function invoked when the task is due
     * @param int      $lock       Seconds a running task keeps its lock in the cache: a run of the same task starting
     *                             before it ends is skipped (0, the default, doesn't lock). The cache driver must be
     *                             shared by the processes and the lock must outlast the task, or it's released too early.
     *
     * @throws InvalidArgumentException When the name is already registered or the expression isn't valid
     */
    public function add(string $name, string $expression, callable $callback, int $lock = 0)
    {
        if (isset($this->tasks[$name])) {
            throw new InvalidArgumentException(sprintf('Task "%s" already registered.', $name));
        }

        $expression = $this->aliases[$expression] ?? $expression;

        // the expression is checked now, not when the task is due
        $this->matches($expression, 0);

        $this->tasks[$name] = ['callback' => $callback, 'expression' => $expression, 'lock' => max(0, $lock)];
    }

    /**
     * Names of the tasks due in the minute of a time.
     *
     * @param int|null $time Timestamp, now by default
     *
     * @return string[]
     */
    public function due($time = null): array
    {
        $time = is_null($time) ? time() : (int) $time;

        return array_keys(array_filter($this->tasks, function ($task) use ($time) {
            return $this->matches($task['expression'], $time);
        }));
    }

    /**
     * Run the tasks due in the minute of a time, an exception doesn't stop the other tasks:
     * it's reported by the errors service, when enabled, and returned.
     *
     * @param int|null $time Timestamp, now by default
     *
     * @return array Name of every task run => null, or the exception it threw
     */
    public function run($time = null): array
    {
        $results = [];

        foreach ($this->due($time) as $name) {
            $lock = $this->tasks[$name]['lock'];
            $cache = $lock > 0 ? $this->cache() : null;
            $key = 'crystal_scheduler.'.sha1($name);

            // still running: not in the results
            if (!is_null($cache) && $this->busy($cache, $key, $lock)) {
                continue;
            }

            try {
                call_user_func($this->tasks[$name]['callback']);

                $results[$name] = null;

                $this->emit('scheduler:ran', ['task' => $name]);
            } catch (Throwable $exception) {
                $results[$name] = $exception;

                $this->emit('scheduler:failed', ['task' => $name, 'exception' => $exception]);
                $errors = $this->deps['errors'] ?? null;

                if (is_object($errors) && method_exists($errors, 'report')) {
                    $errors->report($exception);
                }
            } finally {
                if (!is_null($cache)) {
                    $cache->delete($key);
                }
            }
        }

        return $results;
    }

    /**
     * Take the lock of a task: true when another process holds it (the task is skipped), false when it's taken.
     *
     * With a driver counting without losing counts the first process to increment wins, so two crons
     * starting together can't both take it; the others check and set, with a short window between the two.
     */
    private function busy($cache, string $key, int $lock): bool
    {
        if (is_object($cache) && method_exists($cache, 'canIncrement') && $cache->canIncrement()) {
            return 1 !== $cache->increment($key, $lock);
        }

        if ($cache->has($key)) {
            return true;
        }

        $cache->set($key, true, $lock);

        return false;
    }

    /**
     * The cache service, it can be replaced at runtime.
     *
     * @return object
     */
    private function cache()
    {
        $cache = $this->deps['cache'];

        return is_callable($cache) ? call_user_func($cache) : $cache;
    }

    /**
     * Whether a cron expression matches the minute of a time.
     *
     * @throws InvalidArgumentException When the expression isn't valid
     */
    private function matches(string $expression, int $time): bool
    {
        $fields = preg_split('/\s+/', trim($expression));

        if (5 !== count($fields)) {
            throw new InvalidArgumentException(sprintf('The cron expression "%s" must have 5 fields.', $expression));
        }

        list($minute, $hour, $day, $month, $weekday) = array_map('intval', explode(' ', date('i G j n w', $time)));

        $minutes = $this->field($fields[0], 0, 59, $minute);
        $hours = $this->field($fields[1], 0, 23, $hour);
        $days = $this->field($fields[2], 1, 31, $day);
        $months = $this->field($fields[3], 1, 12, $month);
        // 7 is Sunday too
        $weekdays = $this->field($fields[4], 0, 7, $weekday) || (0 === $weekday && $this->field($fields[4], 0, 7, 7));

        // when both days fields are restricted, one of them is enough, like cron does
        $either = '*' !== $fields[2][0] && '*' !== $fields[4][0];

        return $minutes && $hours && $months && ($either ? $days || $weekdays : $days && $weekdays);
    }

    /**
     * Whether a value matches a field of a cron expression.
     *
     * @throws InvalidArgumentException When the field isn't valid
     */
    private function field(string $field, int $min, int $max, int $value): bool
    {
        $matched = false;

        foreach (explode(',', $field) as $part) {
            if (!preg_match('#^(?:(\*)|(\d+)(?:-(\d+))?)(?:/(\d+))?$#', $part, $match)) {
                throw new InvalidArgumentException(sprintf('The cron field "%s" isn\'t valid.', $field));
            }

            $step = (int) ($match[4] ?? 1);

            if ('*' === $match[1]) {
                $from = $min;
                $to = $max;
            } else {
                $from = (int) $match[2];
                // "5/10" starts from 5, a single number without a step is just that number
                $to = '' !== ($match[3] ?? '') ? (int) $match[3] : (isset($match[4]) ? $max : $from);
            }

            if ($step < 1 || $from < $min || $to > $max || $from > $to) {
                throw new InvalidArgumentException(sprintf('The cron field "%s" isn\'t valid.', $field));
            }

            if ($value >= $from && $value <= $to && 0 === ($value - $from) % $step) {
                $matched = true;
            }
        }

        return $matched;
    }

    /**
     * Dispatch an event of the service, when the listener service can do it.
     */
    private function emit(string $name, array $data = [])
    {
        $listener = $this->deps['listener'] ?? null;

        if (is_object($listener) && method_exists($listener, 'emit')) {
            $listener->emit($name, $data);
        }
    }
};
