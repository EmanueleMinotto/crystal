<?php

$deps['database'] = new class ($deps) {
    /**
     * Dynamic set of dependencies, used to retrieve the listener service.
     *
     * @var array
     */
    private $deps;

    public function __construct(array &$deps = [])
    {
        $this->deps = &$deps;
    }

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
     * Whether `select()` accepts only column names, `ORDER BY` terms and numeric limits.
     *
     * @var bool
     */
    private static $strict = false;

    /**
     * Make `select()` refuse the fields, the order and the limit that aren't plain names and numbers,
     * they're SQL otherwise: turn it on when they come from the request.
     *
     * @throws InvalidArgumentException From `select()`, for the values it refuses
     */
    public static function strictSelect(bool $enabled = true)
    {
        static::$strict = $enabled;
    }

    /**
     * Whether the keys of the conditions must be column names.
     *
     * @var bool
     */
    private static $strictWhere = false;

    /**
     * Make the conditions accept only column names as keys: the other keys are SQL, turn it on when the
     * conditions can come from the request (SQL conditions are still available with `table()->whereRaw()`).
     *
     * @throws InvalidArgumentException From the methods receiving conditions, for the keys it refuses
     */
    public static function strictWhere(bool $enabled = true)
    {
        static::$strictWhere = $enabled;
    }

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

        if (static::$strict) {
            $this->checkSelect(is_array($fields) ? implode(', ', $fields) : $fields, $order, $limit);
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
     * Refuse what isn't a plain list of columns, `ORDER BY` terms or a numeric limit (see `strictSelect()`).
     *
     * @throws InvalidArgumentException
     */
    private function checkSelect($fields, $order, $limit)
    {
        $name = '[a-zA-Z0-9_]+(?:\.[a-zA-Z0-9_]+)?';

        if (!preg_match('/^\s*(?:\*|'.$name.')(?:\s*,\s*(?:\*|'.$name.'))*\s*$/D', (string) $fields)) {
            throw new InvalidArgumentException('The fields of select() must be column names.');
        }

        if (!empty($order) && !preg_match('/^\s*'.$name.'(?:\s+(?:ASC|DESC))?(?:\s*,\s*'.$name.'(?:\s+(?:ASC|DESC))?)*\s*$/Di', (string) $order)) {
            throw new InvalidArgumentException('The order of select() must be column names with ASC or DESC.');
        }

        if (!empty($limit) && !preg_match('/^\s*[0-9]+(?:\s*(?:,|OFFSET)\s*[0-9]+)?\s*$/Di', (string) $limit)) {
            throw new InvalidArgumentException('The limit of select() must be a number.');
        }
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

        $id = is_numeric($lastInsertId)
            ? (int) $lastInsertId
            : $lastInsertId;

        $this->emit('database:created', ['table' => $table, 'values' => $values, 'id' => $id]);

        return $id;
    }

    /**
     * Create a row, or update the existing one with the same values in the `$uniqueBy` columns (they need
     * a unique index): `upsert('counters', ['name' => 'visits', 'total' => 1], ['name'], ['total'])`.
     *
     * @param string[]      $uniqueBy Columns of the unique index
     * @param string[]|null $update   Columns changed when the row exists, all but the unique ones when null,
     *                                none when empty (the existing row is left as it is)
     *
     * @throws LogicException For databases other than MySQL, MariaDB, PostgreSQL and SQLite
     */
    public function upsert(string $table, array $values, array $uniqueBy, $update = null)
    {
        if (empty($values) || empty($uniqueBy)) {
            throw new InvalidArgumentException('Values and unique columns are required.');
        }

        $update = is_null($update) ? array_values(array_diff(array_keys($values), $uniqueBy)) : $update;
        $quote = [$this, 'quoteIdentifier'];
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $this->quoteIdentifier($table),
            implode(', ', array_map($quote, array_keys($values))),
            implode(', ', array_fill(0, count($values), '?'))
        );

        switch ($this->driver()) {
            case 'mysql':
                // without columns to change the first unique one is set to itself: nothing changes
                $set = $update
                    ? array_map(function ($column) {
                        return $this->quoteIdentifier($column).' = VALUES('.$this->quoteIdentifier($column).')';
                    }, $update)
                    : [$this->quoteIdentifier($uniqueBy[0]).' = '.$this->quoteIdentifier($uniqueBy[0])];
                $sql .= ' ON DUPLICATE KEY UPDATE '.implode(', ', $set);

                break;

            case 'sqlite':
            case 'pgsql':
                $sql .= ' ON CONFLICT ('.implode(', ', array_map($quote, $uniqueBy)).') ';
                $sql .= $update
                    ? 'DO UPDATE SET '.implode(', ', array_map(function ($column) {
                        return $this->quoteIdentifier($column).' = excluded.'.$this->quoteIdentifier($column);
                    }, $update))
                    : 'DO NOTHING';

                break;

            default:
                throw new LogicException('upsert() supports MySQL, MariaDB, PostgreSQL and SQLite.');
        }

        $this->query($sql, array_values($values));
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

        $done = $stmt->execute($positional ? array_merge($params, $where['params']) : $params + $where['params']);

        $this->emit('database:updated', ['table' => $table, 'values' => $values, 'where' => $where['sql'], 'params' => $where['params']]);

        return $done;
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

        $done = $stmt->execute($where['params']);

        $this->emit('database:deleted', ['table' => $table, 'where' => $where['sql'], 'params' => $where['params']]);

        return $done;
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
     * - `join($table, $first, $operator, $second)`, `leftJoin(...)`: join another table, name the columns
     *   with the table (`posts.user_id`) and select them, `select(['users.name', 'posts.title'])`;
     *   updating and deleting with a join isn't supported
     * - `groupBy($columns)`, `having($column, $operator, $value)`, `havingRaw($sql, $params)`
     * - `sum($column)`, `avg($column)`, `min($column)`, `max($column)`: a number, null when there are no rows
     * - `chunk($size, $callback)`: the rows in groups, the callback can return false to stop
     * - `softDeletes($column)`: `delete()` sets the column to the current time instead of deleting the rows
     *   and the trashed rows are left out, see `withTrashed()`, `onlyTrashed()`, `restore()` and `forceDelete()`
     * - `hasMany($name, $table, $foreignKey)`, `hasOne(...)`, `belongsTo(...)`: load the related rows of `get()` and
     *   `first()` with a single query for all of them, instead of one for each row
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
            private $joins = [];
            private $groups = [];
            private $having = [];
            private $havingParams = [];
            private $relations = [];
            private $softDeletes;
            private $softDeletesColumn;
            private $trashed = 'without';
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

            /**
             * Join another table: `join('posts', 'users.id', '=', 'posts.user_id')`.
             */
            public function join(string $table, string $first, string $operator, string $second)
            {
                return $this->addJoin('INNER', $table, $first, $operator, $second);
            }

            public function leftJoin(string $table, string $first, string $operator, string $second)
            {
                return $this->addJoin('LEFT', $table, $first, $operator, $second);
            }

            /**
             * @param string|string[] $columns
             */
            public function groupBy($columns)
            {
                foreach ((array) $columns as $column) {
                    $this->groups[] = $this->quote($column);
                }

                return $this;
            }

            /**
             * A condition on a column or an aggregate (`COUNT(*)` isn't a name: use `havingRaw()`).
             *
             * @param mixed $operator Operator, or the value when there are two arguments
             * @param mixed $value
             */
            public function having(string $column, $operator = null, $value = null)
            {
                if (2 === func_num_args()) {
                    $value = $operator;
                    $operator = '=';
                }

                $operator = strtoupper(trim((string) $operator));

                if (!in_array($operator, self::$operators, true) || !is_scalar($value)) {
                    throw new InvalidArgumentException('Invalid operator or value for the "'.$column.'" condition.');
                }

                $this->having[] = $this->quote($column).' '.$operator.' ?';
                $this->havingParams[] = $value;

                return $this;
            }

            /**
             * @param array $params Values of the `?` placeholders
             */
            public function havingRaw(string $sql, array $params = [])
            {
                $this->having[] = '('.$sql.')';
                $this->havingParams = array_merge($this->havingParams, array_values($params));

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
                return $this->load($this->rows());
            }

            /**
             * The first row, null when there are none.
             *
             * @return array|null
             */
            public function first()
            {
                $rows = $this->load($this->firstRows());

                return $rows[0] ?? null;
            }

            /**
             * Value of a column of the first row, null when there are none.
             *
             * @return mixed
             */
            public function value(string $column)
            {
                $rows = (clone $this)->select($column)->firstRows();

                return empty($rows) ? null : array_first($rows[0]);
            }

            /**
             * Values of a column.
             */
            public function pluck(string $column): array
            {
                // the rows are named after the column, without the table
                return array_column((clone $this)->select($column)->rows(), substr(strrchr('.'.$column, '.'), 1));
            }

            public function count(): int
            {
                if (!$this->groups && !$this->having) {
                    return (int) $this->aggregate('COUNT(*)');
                }

                // the groups are counted, not the rows of the first one
                $rows = call_user_func(
                    $this->run,
                    'SELECT COUNT(*) AS aggregate FROM ('.$this->sql('COUNT(*) AS size', false).') AS crystal_groups',
                    array_merge($this->params, $this->havingParams),
                    true
                );

                return (int) $rows[0]['aggregate'];
            }

            /**
             * @return int|float|null
             */
            public function sum(string $column)
            {
                return $this->aggregate('SUM('.$this->quote($column).')');
            }

            /**
             * @return int|float|null
             */
            public function avg(string $column)
            {
                return $this->aggregate('AVG('.$this->quote($column).')');
            }

            /**
             * @return int|float|string|null
             */
            public function min(string $column)
            {
                return $this->aggregate('MIN('.$this->quote($column).')');
            }

            /**
             * @return int|float|string|null
             */
            public function max(string $column)
            {
                return $this->aggregate('MAX('.$this->quote($column).')');
            }

            /**
             * Process the rows in groups of `$size`, ordered like the query (add an `orderBy()` on a
             * unique column to get a stable order). The callback receives the rows and the number of the group,
             * returning false it stops. Changing the rows that the conditions select may skip some of them.
             *
             * @return bool False when the callback stopped it
             */
            public function chunk(int $size, callable $callback): bool
            {
                if ($size < 1) {
                    throw new InvalidArgumentException('The size of the groups must be at least 1.');
                }

                for ($page = 1; ; ++$page) {
                    $copy = clone $this;
                    $copy->limit = $size;
                    $copy->offset = ($page - 1) * $size;
                    $rows = $copy->get();

                    if (empty($rows)) {
                        return true;
                    }

                    if (false === call_user_func($callback, $rows, $page)) {
                        return false;
                    }

                    if (count($rows) < $size) {
                        return true;
                    }
                }
            }

            /**
             * Make `delete()` mark the rows with the time of the deletion instead of removing them: the
             * marked rows are left out of the queries, `restore()` brings them back and `forceDelete()` removes them.
             *
             * @param string $column Column with the time of the deletion, null when not deleted
             */
            public function softDeletes(string $column = 'deleted_at')
            {
                $this->softDeletes = $this->quote($column);
                // qualified with the table: joined tables can have the same column
                $this->softDeletesColumn = $this->quote(false === strpos($column, '.') ? $this->table.'.'.$column : $column);
                $this->trashed = 'without';

                return $this;
            }

            public function withTrashed()
            {
                $this->trashed = 'with';

                return $this;
            }

            public function onlyTrashed()
            {
                $this->trashed = 'only';

                return $this;
            }

            /**
             * Delete the rows for good, trashed or not.
             */
            public function forceDelete(): int
            {
                $this->requireConditions();
                $this->noJoins();

                $copy = clone $this;
                $copy->trashed = 'with';

                return call_user_func(
                    $this->run,
                    'DELETE FROM '.$this->quote($this->table).$copy->clause(),
                    $this->params,
                    false
                );
            }

            /**
             * Bring the trashed rows back.
             */
            public function restore(): int
            {
                $this->requireSoftDeletes();
                $this->requireConditions();
                $this->noJoins();

                $copy = clone $this;
                $copy->trashed = 'only';

                return call_user_func(
                    $this->run,
                    'UPDATE '.$this->quote($this->table).' SET '.$this->softDeletes.' = NULL'.$copy->clause(),
                    $this->params,
                    false
                );
            }

            /**
             * Load the rows of another table with the ones of `get()` and `first()`, in the field `$name`:
             * a list for `hasMany()` (rows of `$table` with the `$foreignKey` equal to the `$localKey` of the row),
             * a row or null for `hasOne()` and for `belongsTo()` (the row of `$table` with the key `$ownerKey`
             * equal to the `$foreignKey` of the row).
             *
             * The callback receives the query of the related rows, to filter or sort them or to load
             * their relations: it must keep the key column in the selected ones.
             *
             * @param callable|null $callback
             */
            public function hasMany(string $name, string $table, string $foreignKey, string $localKey = 'id', $callback = null)
            {
                return $this->relation($name, 'many', $table, $foreignKey, $localKey, $callback);
            }

            /**
             * @param callable|null $callback
             */
            public function hasOne(string $name, string $table, string $foreignKey, string $localKey = 'id', $callback = null)
            {
                return $this->relation($name, 'one', $table, $foreignKey, $localKey, $callback);
            }

            /**
             * @param callable|null $callback
             */
            public function belongsTo(string $name, string $table, string $foreignKey, string $ownerKey = 'id', $callback = null)
            {
                return $this->relation($name, 'owner', $table, $ownerKey, $foreignKey, $callback);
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
                $this->noJoins();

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
                $this->noJoins();

                if (!is_null($this->softDeletes)) {
                    return call_user_func(
                        $this->run,
                        'UPDATE '.$this->quote($this->table).' SET '.$this->softDeletes.' = ?'.$this->clause(),
                        array_merge([date('Y-m-d H:i:s')], $this->params),
                        false
                    );
                }

                return call_user_func(
                    $this->run,
                    'DELETE FROM '.$this->quote($this->table).$this->clause(),
                    $this->params,
                    false
                );
            }

            private function rows(): array
            {
                return $this->fetch(implode(', ', $this->columns));
            }

            /**
             * The first row, in a list, without loading the relations.
             */
            private function firstRows(): array
            {
                $limit = $this->limit;
                $rows = $this->limit(1)->rows();
                $this->limit = $limit;

                return $rows;
            }

            private function aggregate(string $expression)
            {
                $rows = $this->fetch($expression.' AS aggregate', false);

                if (empty($rows) || is_null($rows[0]['aggregate'])) {
                    return 'COUNT(*)' === $expression ? 0 : null;
                }

                $value = $rows[0]['aggregate'];

                return is_numeric($value) ? $value + 0 : $value;
            }

            private function fetch(string $columns, bool $ordered = true): array
            {
                return call_user_func($this->run, $this->sql($columns, $ordered), array_merge($this->params, $this->havingParams), true);
            }

            private function sql(string $columns, bool $ordered): string
            {
                if (!is_null($this->offset) && is_null($this->limit)) {
                    throw new LogicException('An offset needs a limit.');
                }

                $sql = 'SELECT '.$columns.' FROM '.$this->quote($this->table).implode('', $this->joins).$this->clause();

                if ($this->groups) {
                    $sql .= ' GROUP BY '.implode(', ', $this->groups);
                }

                if ($this->having) {
                    $sql .= ' HAVING '.implode(' AND ', $this->having);
                }

                if ($ordered && $this->orders) {
                    $sql .= ' ORDER BY '.implode(', ', $this->orders);
                }

                if ($ordered && !is_null($this->limit)) {
                    $sql .= ' LIMIT '.$this->limit.(is_null($this->offset) ? '' : ' OFFSET '.$this->offset);
                }

                return $sql;
            }

            private function addJoin(string $type, string $table, string $first, string $operator, string $second)
            {
                if (!in_array($operator, ['=', '!=', '<>', '<', '<=', '>', '>='], true)) {
                    throw new InvalidArgumentException('Invalid operator for the join: '.$operator);
                }

                $this->joins[] = ' '.$type.' JOIN '.$this->quote($table).' ON '.$this->quote($first).' '.$operator.' '.$this->quote($second);

                return $this;
            }

            private function relation(string $name, string $type, string $table, string $relatedKey, string $localKey, $callback)
            {
                $this->quote($table);
                $this->quote($relatedKey);
                $this->quote($localKey);

                if (!is_null($callback) && !is_callable($callback)) {
                    throw new InvalidArgumentException('The callback of the "'.$name.'" relation isn\'t callable.');
                }

                $this->relations[$name] = [$type, $table, $relatedKey, $localKey, $callback];

                return $this;
            }

            /**
             * Add the relations to the rows: a query for each relation, whatever the number of rows.
             */
            private function load(array $rows): array
            {
                foreach ($this->relations as $name => $relation) {
                    list($type, $table, $relatedKey, $localKey, $callback) = $relation;
                    $local = substr(strrchr('.'.$localKey, '.'), 1);
                    $related = substr(strrchr('.'.$relatedKey, '.'), 1);
                    $values = [];

                    foreach ($rows as $row) {
                        if (isset($row[$local])) {
                            $values[$row[$local]] = $row[$local];
                        }
                    }

                    $found = [];

                    if ($values) {
                        $query = $this->database->table($table)->where($relatedKey, array_values($values));

                        if ($callback) {
                            call_user_func($callback, $query);
                        }

                        foreach ($query->get() as $item) {
                            $found[$item[$related] ?? null][] = $item;
                        }
                    }

                    foreach ($rows as $index => $row) {
                        $items = isset($row[$local]) ? ($found[$row[$local]] ?? []) : [];
                        $rows[$index][$name] = 'many' === $type ? $items : ($items[0] ?? null);
                    }
                }

                return $rows;
            }

            private function clause(): string
            {
                $conditions = $this->conditions;

                if (!is_null($this->softDeletes) && 'with' !== $this->trashed) {
                    $column = $this->softDeletesColumn;
                    array_unshift($conditions, $column.('only' === $this->trashed ? ' IS NOT NULL' : ' IS NULL'));
                }

                return $conditions ? ' WHERE '.implode(' AND ', $conditions) : '';
            }

            private function requireSoftDeletes()
            {
                if (is_null($this->softDeletes)) {
                    throw new LogicException('Enable the soft deletes with softDeletes() first.');
                }
            }

            private function noJoins()
            {
                if ($this->joins) {
                    throw new LogicException('Updating or deleting rows of a query with joins isn\'t supported.');
                }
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
                        if (static::$strictWhere) {
                            throw new InvalidArgumentException('The keys of the conditions must be column names.');
                        }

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
