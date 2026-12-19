<?php

/**
 * Polyfill for json_validate() function (PHP < 8.3).
 *
 * @see https://www.php.net/manual/en/function.json-validate.php
 */
// @codeCoverageIgnoreStart
if (!function_exists('json_validate')) {
    /**
     * Checks if a string contains valid JSON.
     *
     * @param  string $json  String to check
     * @param  int    $depth Maximum nesting depth
     * @param  int    $flags Only JSON_INVALID_UTF8_IGNORE is supported
     * @return bool
     */
    function json_validate($json, $depth = 512, $flags = 0)
    {
        json_decode($json, false, $depth, $flags);

        return JSON_ERROR_NONE === json_last_error();
    }
}
// @codeCoverageIgnoreEnd
