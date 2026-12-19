<?php

// crystal.min.php: crystal.php without comments and whitespace, built after the formatting
$min = php_strip_whitespace(__DIR__.'/../crystal.php');

if (substr($min, 0, 5) !== '<?php') {
    fwrite(STDERR, "Unable to minify crystal.php\n");

    exit(1);
}

file_put_contents(
    __DIR__.'/../crystal.min.php',
    '<?php /* Crystal PHP microframework, minified: https://github.com/EmanueleMinotto/crystal */ '.ltrim(substr($min, 5))
);
