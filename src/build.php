<?php

$content = file_get_contents(__DIR__.'/main.php');

function get_php_only($file)
{
    return str_replace('<?php', '', file_get_contents($file));
}

function replace_placeholders($content)
{
    $content = str_replace(
        '### AUTOLOADER ###',
        get_php_only(__DIR__.'/autoloader.php'),
        $content
    );

    $polyfillFiles = glob(__DIR__.'/polyfills/*.php');
    $raw = '';

    foreach ($polyfillFiles as $polyfillFile) {
        $raw .= PHP_EOL . get_php_only($polyfillFile);
    }

    $content = str_replace('### POLYFILLS ###', $raw, $content);

    // sorted by name, so the output does not depend on the filesystem
    $serviceFiles = glob(__DIR__.'/services/*.php');
    sort($serviceFiles);
    $raw = '';

    foreach ($serviceFiles as $serviceFile) {
        $raw .= PHP_EOL . get_php_only($serviceFile);
    }

    $content = str_replace('### SERVICES ###', $raw, $content);

    for ($i = 0; $i < 5; $i++) {
        $content = str_replace("\n\n\n", "\n\n", $content);
    }

    return $content;
}

file_put_contents(
    __DIR__.'/../crystal.php',
    replace_placeholders($content)
);
