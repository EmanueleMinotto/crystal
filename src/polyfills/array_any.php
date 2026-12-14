<?php

/**
 * Polyfill for array_any() function (PHP < 8.4).
 *
 * @see https://www.php.net/manual/en/function.array-any.php
 */
// @codeCoverageIgnoreStart
if (!function_exists('array_any')) {
    /**
     * Checks if at least one element of the array satisfies the callback.
     *
     * @param  array    $array    Array to check
     * @param  callable $callback Receives the value and the key, returns a truthy value to match
     * @return bool     True as soon as the callback matches an element, false otherwise
     */
    function array_any(array $array, callable $callback)
    {
        foreach ($array as $key => $value) {
            if (call_user_func($callback, $value, $key)) {
                return true;
            }
        }

        return false;
    }
}
// @codeCoverageIgnoreEnd
