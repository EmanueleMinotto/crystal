<?php

/**
 * Polyfill for str_starts_with() function (PHP < 8.0).
 *
 * @see https://www.php.net/manual/en/function.str-starts-with.php
 */
// @codeCoverageIgnoreStart
if (!function_exists('str_starts_with')) {
    /**
     * Checks if a string starts with a given substring.
     *
     * @param  string $haystack String to search in
     * @param  string $needle   Substring to search for
     * @return bool   True if $haystack starts with $needle (always true for an empty $needle)
     */
    function str_starts_with($haystack, $needle)
    {
        return '' === $needle || 0 === strncmp($haystack, $needle, strlen($needle));
    }
}
// @codeCoverageIgnoreEnd
