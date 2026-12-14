<?php

/**
 * Polyfill for str_contains() function (PHP < 8.0).
 *
 * @see https://www.php.net/manual/en/function.str-contains.php
 */
// @codeCoverageIgnoreStart
if (!function_exists('str_contains')) {
    /**
     * Checks if a string contains a given substring (case-sensitive).
     *
     * @param  string $haystack String to search in
     * @param  string $needle   Substring to search for
     * @return bool   True if $needle is in $haystack (always true for an empty $needle)
     */
    function str_contains($haystack, $needle)
    {
        return '' === $needle || false !== strpos($haystack, $needle);
    }
}
// @codeCoverageIgnoreEnd
