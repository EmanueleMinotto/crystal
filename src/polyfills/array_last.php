<?php

/**
 * Polyfill for array_last() function (PHP < 8.5).
 *
 * @see https://www.php.net/manual/en/function.array-last.php
 */
// @codeCoverageIgnoreStart
if (!function_exists('array_last')) {
    /**
     * Returns the last value of the array.
     *
     * @param  array $array Array to read
     * @return mixed The last value, null for an empty array
     */
    function array_last(array $array)
    {
        // $array is a copy: moving its internal pointer has no side effects
        return [] === $array ? null : end($array);
    }
}
// @codeCoverageIgnoreEnd
