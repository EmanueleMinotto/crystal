<?php

/**
 * Polyfill for str_ends_with() function (PHP < 8.0).
 *
 * @see https://www.php.net/manual/en/function.str-ends-with.php
 */
// @codeCoverageIgnoreStart
if (!function_exists('str_ends_with')) {
    /**
     * Checks if a string ends with a given substring.
     *
     * @param  string $haystack String to search in
     * @param  string $needle   Substring to search for
     * @return bool   True if $haystack ends with $needle (always true for an empty $needle)
     */
    function str_ends_with($haystack, $needle)
    {
        return '' === $needle || ('' !== $haystack && 0 === substr_compare($haystack, $needle, -strlen($needle)));
    }
}
// @codeCoverageIgnoreEnd
