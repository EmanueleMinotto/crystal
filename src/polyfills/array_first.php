<?php

/**
 * Polyfill for array_first() function (PHP < 8.5).
 *
 * @see https://www.php.net/manual/en/function.array-first.php
 */
// @codeCoverageIgnoreStart
if (!function_exists('array_first')) {
    /**
     * Returns the first value of the array.
     *
     * @param  array $array Array to read
     * @return mixed The first value, null for an empty array
     */
    function array_first(array $array)
    {
        // $array is a copy: moving its internal pointer has no side effects
        return [] === $array ? null : reset($array);
    }
}
// @codeCoverageIgnoreEnd
