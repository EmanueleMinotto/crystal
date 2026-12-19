<?php

$deps['database'] = new class () {
    /**
     * Shared PDO instance.
     *
     * @var PDO
     */
    private static $pdo;

    /**
     * Name of the PDO driver, like "mysql" or "sqlite".
     *
     * @var string
     */
    private static $driver;

    /**
     * Set a shared PDO connection.
     */
    public static function setPdo(PDO $pdo)
    {
        static::$pdo = $pdo;
        static::$driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        static::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        static::$pdo->setAttribute(PDO::ATTR_STRINGIFY_FETCHES, true);
    }

    /**
     * Name of the PDO driver of the connection, like "mysql" or "sqlite".
     *
     * @throws LogicException When no connection was set
     */
    public function driver(): string
    {
        static::pdo();

        return (string) static::$driver;
    }

    /**
     * Shared PDO connection, set with `setPdo()`.
     *
     * @throws LogicException When no connection was set
     */
    private static function pdo(): PDO
    {
        if (is_null(static::$pdo)) {
            throw new LogicException('The database service has no connection, set it with $mf(\'database\')::setPdo(new PDO(...)).');
        }

        return static::$pdo;
    }

    /**
     * Quote a table or column name, using the syntax of the database.
     *
     * Names containing a dot (like `schema.table`) are quoted part by part.
     */
    public function quoteIdentifier(string $name): string
    {
        switch (static::$driver) {
            case 'mysql':
                // SQLite reads unknown double quoted identifiers as strings
            case 'sqlite':
                $quotes = ['`', '`'];

                break;

            case 'sqlsrv':
            case 'dblib':
                $quotes = ['[', ']'];

                break;

            default:
                // SQL standard, used by PostgreSQL, Oracle, ...
                $quotes = ['"', '"'];
        }

        return implode('.', array_map(function ($part) use ($quotes) {
            return $quotes[0].str_replace($quotes[1], $quotes[1].$quotes[1], $part).$quotes[1];
        }, explode('.', $name)));
    }

    /**
     * Execute a query and parse result rows as array.
     */
    public function query(string $sql, array $params = [])
    {
        $stmt = static::pdo()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * A simple query builder, parsing all the results as array of array.
     *
     * @param array|string              $fields
     * @param array|integer|string|null $where
     * @param string|null               $order
     * @param string|null               $limit
     */
    public function select(string $table, $fields = '*', $where = null, $order = null, $limit = null)
    {
        if (empty($fields)) {
            $fields = '*';
        }

        if (is_scalar($fields) && preg_match('/[a-zA-Z0-9\_]+/', $fields)) {
            $fields = [$fields];
        }

        if (is_array($fields)) {
            $fields = join(', ', array_map(function ($field) {
                return preg_match('/^[a-zA-Z0-9\_]+$/', $field)
                    ? $this->quoteIdentifier($field)
                    : $field;
            }, $fields));
        }

        $sql = sprintf('SELECT %s FROM %s', $fields, $this->quoteIdentifier($table));

        $params = [];

        if (!empty($where)) {
            $where = $this->buildWhereCondition($where);

            $params += $where['params'];
            $sql .= sprintf(' WHERE %s', $where['sql']);
        }

        if (!empty($order)) {
            $sql .= sprintf(' ORDER BY %s', $order);
        }

        if (!empty($limit)) {
            $sql .= sprintf(' LIMIT %s', $limit);
        }

        return $this->query($sql, $params);
    }

    /**
     * Given an array of columns and values, creates a row in the table.
     *
     * @return integer|string
     */
    public function create(string $table, array $values)
    {
        if (empty($values)) {
            throw new InvalidArgumentException('No values to create the row with.');
        }

        // positional placeholders: the column names (that can come from a request) are only quoted
        $params = array_values($values);
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $this->quoteIdentifier($table),
            implode(', ', array_map([$this, 'quoteIdentifier'], array_keys($values))),
            implode(', ', array_fill(0, count($params), '?'))
        );

        if ('pgsql' === static::$driver) {
            // lastInsertId() fails without a sequence, aborting the current transaction
            $rows = $this->query($sql.' RETURNING *', $params);
            $lastInsertId = $rows[0]['id'] ?? false;
        } else {
            $this->query($sql, $params);
            $lastInsertId = static::pdo()->lastInsertId();
        }

        // without auto increment (MySQL returns "0") the inserted id is used
        if (empty($lastInsertId) && isset($values['id'])) {
            $lastInsertId = $values['id'];
        }

        return is_numeric($lastInsertId)
            ? (int) $lastInsertId
            : $lastInsertId;
    }

    /**
     * Retrieve a single record.
     */
    public function read(string $table, $where, $key = 'id')
    {
        $where = $this->where($where, $key);
        $stmt = static::pdo()->prepare(sprintf(
            'SELECT * FROM %s WHERE %s LIMIT 1',
            $this->quoteIdentifier($table),
            $where['sql']
        ));
        $stmt->execute($where['params']);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Update one or more records based on the shared conditions system.
     */
    public function update(string $table, array $values, $where, $key = 'id')
    {
        if (empty($values)) {
            throw new InvalidArgumentException('No values to update the rows with.');
        }

        $where = $this->where($where, $key);
        // placeholders can't be mixed: positional for conditions with "?", named and numbered
        // otherwise (column names are never used as placeholders), so they don't collide with the ones of the conditions
        $positional = !empty($where['params']) && array_is_list($where['params']);
        $set = [];
        $params = [];

        $index = 0;

        foreach ($values as $column => $value) {
            $placeholder = $positional ? '?' : ':crystal_set_'.$index++;
            $set[] = sprintf('%s = %s', $this->quoteIdentifier($column), $placeholder);

            if ($positional) {
                $params[] = $value;
            } else {
                $params[$placeholder] = $value;
            }
        }

        $stmt = static::pdo()->prepare(sprintf(
            'UPDATE %s SET %s WHERE %s',
            $this->quoteIdentifier($table),
            implode(', ', $set),
            $where['sql']
        ));

        return $stmt->execute($positional ? array_merge($params, $where['params']) : $params + $where['params']);
    }

    /**
     * Delete one or more records based on the shared conditions system.
     */
    public function delete(string $table, $where, $key = 'id')
    {
        $where = $this->where($where, $key);
        $stmt = static::pdo()->prepare(sprintf(
            'DELETE FROM %s WHERE %s',
            $this->quoteIdentifier($table),
            $where['sql']
        ));

        return $stmt->execute($where['params']);
    }

    /**
     * Query builder of a table, the methods can be chained:
     *
     *     $database->table('users')->where('active', 1)->where('age', '>=', 18)->orderBy('name')->limit(10)->get();
     *
     * Values are always query parameters, table and column names are quoted and
     * must be plain names (letters, numbers, underscores and dots), so they can't
     * contain SQL.
     *
     * - `where($column, $value)`, `where($column, $operator, $value)`: conditions joined by AND.
     *   Operators are `=`, `!=`, `<>`, `<`, `<=`, `>`, `>=`, `LIKE` and `NOT LIKE`; an array
     *   is `IN` (`NOT IN` with `!=`), `null` is `IS NULL` (`IS NOT NULL` with `!=`)
     * - `whereRaw($sql, $params)`: an SQL condition with `?` placeholders
     * - `select($columns)`, `orderBy($column, $direction)`, `limit($limit)`, `offset($offset)` (needs a limit)
     * - `get()` (rows), `first()` (a row or null), `value($column)`, `pluck($column)`, `count()`, `exists()`
     * - `update($values)` and `delete()` return the number of rows, they need a condition
     *
     * @return object
     */
    public function table(string $table)
    {
        $run = function (string $sql, array $params, bool $fetch) {
            $stmt = static::pdo()->prepare($sql);
            $stmt->execute($params);

            return $fetch ? $stmt->fetchAll(PDO::FETCH_ASSOC) : $stmt->rowCount();
        };

        return new class ($this, $table, $run) {
            private $database;
            private $table;
            private $run;
            private $columns = ['*'];
            private $conditions = [];
            private $params = [];
            private $orders = [];
            private $limit;
            private $offset;

            private static $operators = ['=', '!=', '<>', '<', '<=', '>', '>=', 'LIKE', 'NOT LIKE'];

            public function __construct($database, string $table, callable $run)
            {
                $this->database = $database;
                $this->table = $table;
                $this->quote($table);
                $this->run = $run;
            }

            public function select($columns = ['*'])
            {
                $this->columns = array_map(function ($column) {
                    return '*' === $column ? '*' : $this->quote($column);
                }, (array) $columns);

                return $this;
            }

            /**
             * @param mixed $operator Operator, or the value when there are two arguments
             * @param mixed $value
             */
            public function where(string $column, $operator = null, $value = null)
            {
                if (2 === func_num_args()) {
                    $value = $operator;
                    $operator = '=';
                }

                $operator = strtoupper(trim((string) $operator));
                $quoted = $this->quote($column);

                if (is_null($value) && in_array($operator, ['=', '!=', '<>'], true)) {
                    $this->conditions[] = $quoted.('=' === $operator ? ' IS NULL' : ' IS NOT NULL');

                    return $this;
                }

                if (is_array($value)) {
                    if (!in_array($operator, ['=', '!=', '<>'], true)) {
                        throw new InvalidArgumentException('Only the = and != operators can be used with arrays.');
                    }

                    // an empty list matches nothing (or everything for NOT IN)
                    $this->conditions[] = empty($value)
                        ? ('=' === $operator ? '1 = 0' : '1 = 1')
                        : $quoted.('=' === $operator ? ' IN ' : ' NOT IN ').'('.implode(', ', array_fill(0, count($value), '?')).')';
                    $this->params = array_merge($this->params, array_values($value));

                    return $this;
                }

                if (!in_array($operator, self::$operators, true) || !is_scalar($value)) {
                    throw new InvalidArgumentException('Invalid operator or value for the "'.$column.'" condition.');
                }

                $this->conditions[] = $quoted.' '.$operator.' ?';
                $this->params[] = $value;

                return $this;
            }

            /**
             * @param array $params Values of the `?` placeholders
             */
            public function whereRaw(string $sql, array $params = [])
            {
                $this->conditions[] = '('.$sql.')';
                $this->params = array_merge($this->params, array_values($params));

                return $this;
            }

            public function orderBy(string $column, string $direction = 'asc')
            {
                $direction = strtoupper($direction);

                if (!in_array($direction, ['ASC', 'DESC'], true)) {
                    throw new InvalidArgumentException('The direction must be asc or desc.');
                }

                $this->orders[] = $this->quote($column).' '.$direction;

                return $this;
            }

            public function limit(int $limit)
            {
                $this->limit = max(0, $limit);

                return $this;
            }

            public function offset(int $offset)
            {
                $this->offset = max(0, $offset);

                return $this;
            }

            /**
             * Rows, each one an array.
             */
            public function get(): array
            {
                return $this->fetch(implode(', ', $this->columns));
            }

            /**
             * The first row, null when there are none.
             *
             * @return array|null
             */
            public function first()
            {
                $limit = $this->limit;
                $rows = $this->limit(1)->get();
                $this->limit = $limit;

                return $rows[0] ?? null;
            }

            /**
             * Value of a column of the first row, null when there are none.
             *
             * @return mixed
             */
            public function value(string $column)
            {
                $row = $this->select($column)->first();

                return is_null($row) ? null : array_first($row);
            }

            /**
             * Values of a column.
             */
            public function pluck(string $column): array
            {
                // the rows are named after the column, without the table
                return array_column($this->select($column)->get(), substr(strrchr('.'.$column, '.'), 1));
            }

            public function count(): int
            {
                $rows = $this->fetch('COUNT(*) AS aggregate', false);

                return (int) $rows[0]['aggregate'];
            }

            public function exists(): bool
            {
                return $this->count() > 0;
            }

            /**
             * Update the rows, returning how many.
             *
             * @throws LogicException Without conditions: it would change every row
             */
            public function update(array $values): int
            {
                if (empty($values)) {
                    throw new InvalidArgumentException('No values to update the rows with.');
                }

                $this->requireConditions();

                $set = implode(', ', array_map(function ($column) {
                    return $this->quote($column).' = ?';
                }, array_keys($values)));

                return call_user_func(
                    $this->run,
                    'UPDATE '.$this->quote($this->table).' SET '.$set.$this->clause(),
                    array_merge(array_values($values), $this->params),
                    false
                );
            }

            /**
             * Delete the rows, returning how many.
             *
             * @throws LogicException Without conditions: it would delete every row
             */
            public function delete(): int
            {
                $this->requireConditions();

                return call_user_func(
                    $this->run,
                    'DELETE FROM '.$this->quote($this->table).$this->clause(),
                    $this->params,
                    false
                );
            }

            private function fetch(string $columns, bool $ordered = true): array
            {
                if (!is_null($this->offset) && is_null($this->limit)) {
                    throw new LogicException('An offset needs a limit.');
                }

                $sql = 'SELECT '.$columns.' FROM '.$this->quote($this->table).$this->clause();

                if ($ordered && $this->orders) {
                    $sql .= ' ORDER BY '.implode(', ', $this->orders);
                }

                if ($ordered && !is_null($this->limit)) {
                    $sql .= ' LIMIT '.$this->limit.(is_null($this->offset) ? '' : ' OFFSET '.$this->offset);
                }

                return call_user_func($this->run, $sql, $this->params, true);
            }

            private function clause(): string
            {
                return $this->conditions ? ' WHERE '.implode(' AND ', $this->conditions) : '';
            }

            private function requireConditions()
            {
                if (empty($this->conditions)) {
                    throw new LogicException('Updating or deleting without conditions would change every row.');
                }
            }

            /**
             * A table or column name, quoted: it can't contain SQL.
             */
            private function quote(string $name): string
            {
                if (!preg_match('/^[a-zA-Z0-9_]+(\\.[a-zA-Z0-9_]+)*$/', $name)) {
                    throw new InvalidArgumentException('Invalid name: '.$name);
                }

                return $this->database->quoteIdentifier($name);
            }
        };
    }

    // === TRANSACTIONS ===
    /**
     * @link https://www.php.net/manual/en/pdo.begintransaction.php
     */
    public function beginTransaction()
    {
        return static::pdo()->beginTransaction();
    }

    /**
     * @link https://www.php.net/manual/en/pdo.commit.php
     */
    public function commit()
    {
        return static::pdo()->commit();
    }

    /**
     * @link https://www.php.net/manual/en/pdo.rollback.php
     */
    public function rollBack()
    {
        return static::pdo()->rollBack();
    }

    /**
     * @link https://www.php.net/manual/en/pdo.intransaction.php
     */
    public function inTransaction()
    {
        return static::pdo()->inTransaction();
    }

    /**
     * Grouping of database operations, this allows their executions
     * without making changes if one of them fails.
     *
     * @return mixed The output of the callback.
     */
    public function transactional(callable $callback)
    {
        // inside a transaction the callback is part of it: the outer one commits or rolls back
        if ($this->inTransaction()) {
            return $callback();
        }

        $this->beginTransaction();

        try {
            $output = $callback();

            $this->commit();

            return $output;
        } catch (Throwable $exception) {
            // the transaction may be already closed (like by the implicit commit of a DDL statement in MySQL)
            if ($this->inTransaction()) {
                $this->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * Conditions of read, update and delete: associative arrays are
     * conditions like the ones of select, other values are matched by the key.
     */
    private function where($where, $key): array
    {
        return is_array($where) && !empty($where) && !array_is_list($where)
            ? $this->buildWhereCondition($where)
            : $this->buildWhereCondition($where, $key);
    }

    private function buildWhereCondition(): array
    {
        $value = func_get_arg(0);

        if (1 === func_num_args()) {
            if (empty($value)) {
                return [
                    'params' => [],
                    'sql' => ''
                ];
            }

            // 1 => `id` = 1
            // 'foo' => `id` = "foo"
            // [1, 'foo'] => `id` IN (1, "foo")
            if (is_scalar($value) || array_is_list($value)) {
                return $this->buildWhereCondition($value, 'id');
            }

            if (is_array($value)) {
                // ['field1 >= ? AND field1 <= ?' => [42, 100], 'field2 LIKE ?' => '%test%'] => (field1 >= ? AND field1 <= ?) AND field2 LIKE ?
                // ['bar' => 'foo', 'lorem' => 'ipsum'] => `bar` = "foo" AND `lorem` = "ipsum"
                $sql = '';
                $params = [];
                $positional = false;
                $named = false;

                // PDO can't combine named and positional placeholders (SQLite binds the
                // positional values to the named placeholders), so the conditions on the
                // columns use the placeholders of the SQL conditions
                foreach ($value as $k => $v) {
                    if (!preg_match('/^[a-zA-Z0-9\_]+$/', $k)) {
                        $positional = $positional || is_scalar($v) || (is_array($v) && !empty($v) && array_is_list($v));
                        $named = $named || (is_array($v) && !array_is_list($v));
                    }
                }

                if ($positional && $named) {
                    throw new InvalidArgumentException('Named and positional placeholders can\'t be combined in the same conditions.');
                }

                foreach ($value as $k => $v) {
                    if (preg_match('/^[a-zA-Z0-9\_]+$/', $k)) {
                        $column = $k;
                        $k = sprintf('%s = %s', $this->quoteIdentifier($column), $positional ? '?' : ':'.$column);
                        $v = $positional ? [$v] : [$column => $v];
                    }

                    if (!empty($sql)) {
                        $sql .= ' AND ';
                    }

                    $sql .= sprintf('(%s)', $k);

                    if (is_scalar($v)) {
                        $v = [$v];
                    }

                    if (array_is_list($v)) {
                        array_push($params, ...$v);

                        continue;
                    }

                    $params += $v;
                }

                return [
                    'params' => $params,
                    'sql' => $sql,
                ];
            }
        }

        if (2 === func_num_args()) {
            $key = func_get_arg(1);
            $prefixed = ':'.$key;

            if (is_array($value) && array_is_list($value)) {
                // [], 'bar' => no rows, instead of an invalid `bar` IN ()
                if (empty($value)) {
                    return [
                        'params' => [],
                        'sql' => '1 = 0',
                    ];
                }

                // [1, 2], 'bar' => `bar` IN (1, 2), a placeholder for each value
                $params = [];

                foreach (array_values($value) as $index => $item) {
                    $params[$prefixed.'_'.$index] = $item;
                }

                return [
                    'params' => $params,
                    'sql' => sprintf('%s IN (%s)', $this->quoteIdentifier($key), implode(', ', array_keys($params))),
                ];
            }

            // 'foo', 'bar' => `bar` = "foo"
            return [
                'params' => [
                    $prefixed => $value
                ],
                'sql' => sprintf('%s = %s', $this->quoteIdentifier($key), $prefixed),
            ];
        }

        // not reachable: other types are refused by array_is_list() above
        throw new InvalidArgumentException(sprintf('Conditions of type "%s" are not supported.', gettype($value)));
    }
};
