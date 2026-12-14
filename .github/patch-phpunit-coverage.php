<?php

// The PHPT template of PHPUnit stops the code coverage in a shutdown function registered before the test runs,
// so the code run by the shutdown functions of crystal ($mf(function () {...}), the routes) is never counted.
// This defers the stop after them. It fails if the template changed, so a PHPUnit update can't hide it.
$file = __DIR__.'/../vendor/phpunit/phpunit/src/Runner/Phpt/templates/phpt.tpl';
$template = file_get_contents($file);

$start = "register_shutdown_function(\n    function() use (\$__phpunit_coverage) {";
$end = "        file_put_contents('{coverageFile}', serialize(\$output));\n    }\n);";

if (1 !== substr_count($template, $start) || 1 !== substr_count($template, $end)) {
    fwrite(STDERR, "The PHPT template of PHPUnit changed, update .github/patch-phpunit-coverage.php\n");
    exit(1);
}

// each shutdown function registered while the others run goes last: 5 levels cover the nested ones
$defer = "\$__defer = function (\$level, \$stop) use (&\$__defer) {\n"
    ."    register_shutdown_function(function () use (\$level, \$stop, &\$__defer) {\n"
    ."        \$level > 0 ? \$__defer(\$level - 1, \$stop) : \$stop();\n"
    ."    });\n};\n"
    ."\$__defer(5, function () use (\$__phpunit_coverage) {";

$template = str_replace($start, $defer, $template);
$template = str_replace($end, "        file_put_contents('{coverageFile}', serialize(\$output));\n});", $template);

file_put_contents($file, $template);
