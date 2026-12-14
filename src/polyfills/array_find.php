<?php

/**
 * Polyfill for array_find() function (PHP < 8.4).
 *
 * @see https://www.php.net/manual/en/function.array-find.php
 */
// @codeCoverageIgnoreStart
if (!function_exists('array_find')) {
    /**
     * Returns the first element of the array that satisfies the callback.
     *
     * @param  array    $array    Array to search in
     * @param  callable $callback Receives the value and the key, returns a truthy value to match
     * @return mixed    The first matching value, null if there is none
     */
    function array_find(array $array, callable $callback)
    {
        foreach ($array as $key => $value) {
            if (call_user_func($callback, $value, $key)) {
                return $value;
            }
        }

        return null;
    }
}
// @codeCoverageIgnoreEnd
