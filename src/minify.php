<?php

// crystal.min.php: crystal.php without comments and whitespace, and with the local variables of the
// functions renamed to the shortest names. It's built after the formatting.
//
// Only the local variables are renamed: parameters keep their names (named arguments), and so do the
// variables shared with a closure (use), declared static or global, the properties and every variable of the
// functions that need the names at runtime (extract, compact, $$name, include, eval...).

function crystal_rename_locals($code)
{
    $tokens = token_get_all($code);
    $count = count($tokens);
    $scopes = [];
    $stack = [];
    $braces = [];
    $parentheses = 0;
    $classParentheses = null;
    $reserved = ['this' => 1, 'GLOBALS' => 1, '_SERVER' => 1, '_GET' => 1, '_POST' => 1, '_COOKIE' => 1, '_FILES' => 1, '_ENV' => 1, '_REQUEST' => 1, '_SESSION' => 1,'argv' => 1, 'argc' => 1, 'http_response_header' => 1, 'php_errormsg' => 1];

    $significant = function ($from, $step) use ($tokens, $count) {
        for ($i = $from; $i >= 0 && $i < $count; $i += $step) {
            if (!is_array($tokens[$i]) || !in_array($tokens[$i][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                return $i;
            }
        }

        return null;
    };
    $is = function ($i, $token) use ($tokens) {
        return null !== $i && (is_array($tokens[$i]) ? $tokens[$i][0] === $token : $tokens[$i] === $token);
    };
    $current = function () use (&$stack) {
        return $stack ? end($stack) : null;
    };
    $keep = function ($scope, $name) use (&$scopes) {
        $scopes[$scope]['keep'][$name] = true;
    };

    for ($i = 0; $i < $count; ++$i) {
        $token = $tokens[$i];
        $id = is_array($token) ? $token[0] : null;
        $scope = $current();
        $inFunction = null !== $scope && !$scopes[$scope]['class'];

        if (T_FUNCTION === $id && !$is($significant($i - 1, -1), T_USE)) {
            $open = $significant($i + 1, 1);
            $open = $is($open, '&') ? $significant($open + 1, 1) : $open;
            $open = $is($open, T_STRING) ? $significant($open + 1, 1) : $open;

            if (!$is($open, '(')) {
                continue;
            }

            $new = count($scopes);
            $scopes[] = ['vars' => [], 'keep' => [], 'all' => false, 'class' => false];
            $j = $open;

            for ($depth = 0; $j < $count; ++$j) {
                $depth += $is($j, '(') ? 1 : ($is($j, ')') ? -1 : 0);

                if ($is($j, T_VARIABLE)) {
                    $keep($new, substr($tokens[$j][1], 1));
                }

                if (0 === $depth) {
                    break;
                }
            }

            $j = $significant($j + 1, 1);

            if ($is($j, T_USE)) {
                for ($j = $significant($j + 1, 1), $depth = 0; $j < $count; ++$j) {
                    $depth += $is($j, '(') ? 1 : ($is($j, ')') ? -1 : 0);

                    if ($is($j, T_VARIABLE)) {
                        $name = substr($tokens[$j][1], 1);
                        $keep($new, $name);
                        $inFunction && $keep($scope, $name);
                    }

                    if (0 === $depth) {
                        break;
                    }
                }

                $j = $significant($j + 1, 1);
            }

            while (null !== $j && !$is($j, '{') && !$is($j, ';')) {
                $j = $significant($j + 1, 1);
            }

            if ($is($j, '{')) {
                $stack[] = $new;
                $braces[] = $new;
                $i = $j;
            }

            continue;
        }

        if ((T_CLASS === $id || T_INTERFACE === $id || T_TRAIT === $id) && !$is($significant($i - 1, -1), T_DOUBLE_COLON)) {
            $classParentheses = $parentheses;

            continue;
        }

        if ('(' === $token) {
            ++$parentheses;
        } elseif (')' === $token) {
            --$parentheses;
        } elseif ('{' === $token && null !== $classParentheses && $classParentheses === $parentheses) {
            $scopes[] = ['vars' => [], 'keep' => [], 'all' => false, 'class' => true];
            $stack[] = count($scopes) - 1;
            $braces[] = count($scopes) - 1;
            $classParentheses = null;
        } elseif ('{' === $token || T_CURLY_OPEN === $id || T_DOLLAR_OPEN_CURLY_BRACES === $id) {
            $braces[] = null;
        } elseif ('}' === $token) {
            if (null !== array_pop($braces)) {
                array_pop($stack);
            }
        } elseif ($inFunction) {
            if (T_VARIABLE === $id) {
                $name = substr($token[1], 1);

                if (!$is($significant($i - 1, -1), T_DOUBLE_COLON) && !isset($reserved[$name])) {
                    $scopes[$scope]['vars'][] = $i;
                }
            } elseif ((T_STATIC === $id || T_GLOBAL === $id) && $is($significant($i + 1, 1), T_VARIABLE)) {
                for ($j = $i + 1; $j < $count && !$is($j, ';'); ++$j) {
                    $is($j, T_VARIABLE) && $keep($scope, substr($tokens[$j][1], 1));
                }
            } elseif ('$' === $token
                || in_array($id, [T_STRING_VARNAME, T_EVAL, T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE], true)
                || (T_STRING === $id && in_array(strtolower($token[1]), ['extract', 'compact', 'get_defined_vars', 'parse_str'], true))
            ) {
                $scopes[$scope]['all'] = true;
            }
        }
    }

    foreach ($scopes as $scope) {
        if ($scope['all'] || $scope['class']) {
            continue;
        }

        $frequency = [];

        foreach ($scope['vars'] as $i) {
            $name = substr($tokens[$i][1], 1);
            isset($scope['keep'][$name]) || $frequency[$name] = ($frequency[$name] ?? 0) + 1;
        }

        arsort($frequency);
        $map = [];
        $next = 0;

        foreach (array_keys($frequency) as $name) {
            do {
                $short = crystal_short_name($next++);
            } while (isset($scope['keep'][$short]) || isset($reserved[$short]));

            $map[$name] = $short;
        }

        foreach ($scope['vars'] as $i) {
            $name = substr($tokens[$i][1], 1);
            isset($map[$name]) && $tokens[$i][1] = '$'.$map[$name];
        }
    }

    $output = '';

    foreach ($tokens as $token) {
        $output .= is_array($token) ? $token[1] : $token;
    }

    return $output;
}

// a, b... z, A... Z, aa, ab...
function crystal_short_name($number)
{
    $letters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $name = '';

    do {
        $name = $letters[$number % 52].$name;
        $number = intdiv($number, 52) - 1;
    } while ($number >= 0);

    return $name;
}

$min = php_strip_whitespace(__DIR__.'/../crystal.php');

if (substr($min, 0, 5) !== '<?php') {
    fwrite(STDERR, "Unable to minify crystal.php\n");

    exit(1);
}

$min = crystal_rename_locals($min);

// a renaming bug must fail the build, not ship
$file = tempnam(sys_get_temp_dir(), 'crystal');
file_put_contents($file, $min);
$check = shell_exec('php -l '.escapeshellarg($file).' 2>&1');
unlink($file);

if (false === strpos($check, 'No syntax errors')) {
    fwrite(STDERR, "The minified crystal.php has syntax errors:\n$check");

    exit(1);
}

file_put_contents(
    __DIR__.'/../crystal.min.php',
    '<?php /* Crystal PHP microframework, minified: https://github.com/EmanueleMinotto/crystal */ '.ltrim(substr($min, 5))
);
