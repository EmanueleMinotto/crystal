<?php

/**
 * Polyfill for array_all() function (PHP < 8.4).
 *
 * @see https://www.php.net/manual/en/function.array-all.php
 */
// @codeCoverageIgnoreStart
if (!function_exists('array_all')) {
    /**
     * Checks if all the elements of the array satisfy the callback.
     *
     * @param  array    $array    Array to check
     * @param  callable $callback Receives the value and the key, returns a truthy value to match
     * @return bool     False as soon as the callback does not match an element, true otherwise (also for empty arrays)
     */
    function array_all(array $array, callable $callback)
    {
        foreach ($array as $key => $value) {
            if (!call_user_func($callback, $value, $key)) {
                return false;
            }
        }

        return true;
    }
}
// @codeCoverageIgnoreEnd
