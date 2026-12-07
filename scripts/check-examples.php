<?php
// Runs every PHP example of the guide against eugene-erg/open-api, so the guide cannot drift away
// from the package unnoticed.
//
//   php scripts/check-examples.php path/to/vendor/autoload.php
//
// A fragment runs on top of examples/prelude.php and of the blocks above it on the same page (their
// output discarded), which hold the variables it refers to; `use` lines are merged. A block right after <!-- not run --> is skipped. When an
// example prints something and the next block follows it directly, the output has to be that block.

declare(strict_types = 1);

$autoload = realpath($argv[1] ?? '') ?: exit("Usage: php scripts/check-examples.php path/to/vendor/autoload.php\n");
$filter = $argv[2] ?? null;
$prelude = (string) file_get_contents(__DIR__ . '/examples/prelude.php');
$minimal = '{"openapi":"3.0.3","info":{"title":"Example","version":"1.0.0"},"paths":{}}';
$failed = 0;
$count = 0;

function uses(string $code): array
{
    preg_match_all('{^use\s+(?:function\s+)?([^;]+?)(?:\s+as\s+(\w+))?;\s*$}m', $code, $matches, PREG_SET_ORDER);
    $result = [];

    foreach ($matches as $match) {
        $alias = $match[2] ?? '' ?: substr((string) strrchr('\\' . $match[1], '\\'), 1);
        $result[$alias] = $match[0];
    }

    return $result;
}

foreach (glob(__DIR__ . '/../docs/guide/*.md') as $file) {
    $markdown = (string) file_get_contents($file);
    preg_match_all('{(<!-- not run -->\s*)?```php\n(.*?)```(\s*```\w*\n(.*?)```)?}s', $markdown, $blocks, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

    $before = '';

    foreach ($blocks as $block) {
        if ($block[1][0] !== '' || ($filter !== null && !str_contains(basename($file), $filter))) {
            continue;
        }

        $code = $block[2][0];
        $line = substr_count(substr($markdown, 0, $block[0][1]), "\n") + 1;
        $name = basename($file) . ':' . $line;
        $uses = uses($prelude);

        foreach (uses($before . "\n" . $code) as $alias => $use) {
            $uses[$alias] = $use;
        }

        $body = preg_replace('{^use\s+[^;]+;\s*$\n?}m', '', $code);
        $preludeBody = preg_replace('{^(<\?php|use\s+[^;]+;\s*)$\n?}m', '', $prelude);
        $earlier = preg_replace('{^use\s+[^;]+;\s*$\n?}m', '', $before);
        $script = "<?php\ndeclare(strict_types = 1);\nrequire '$autoload';\n" . implode("\n", $uses)
            . "\n$preludeBody\nob_start();\n$earlier\nob_end_clean();\n$body";
        $before .= "\n" . $code;
        $directory = sys_get_temp_dir() . '/open-api-docs-' . bin2hex(random_bytes(4));
        mkdir($directory);

        foreach (['openapi.json', 'components.json', 'paths.json'] as $document) {
            file_put_contents("$directory/$document", $minimal);
        }

        file_put_contents("$directory/example.php", $script);
        exec('cd ' . escapeshellarg($directory) . ' && ' . escapeshellarg(PHP_BINARY) . ' -d error_reporting=E_ALL example.php 2>&1', $out, $status);
        $text = implode("\n", $out);
        $count++;

        $expected = isset($block[4]) && $block[4][1] >= 0 ? trim($block[4][0]) : null;

        if ($status !== 0 || preg_match('{Warning|Deprecated|Notice}', $text)) {
            $failed++;
            echo "FAIL $name\n$text\n\n";
        } elseif ($expected !== null && trim($text) !== '' && trim($text) !== $expected) {
            $failed++;
            echo "DIFF $name: the example prints\n$text\n\n";
        } elseif (getenv('VERBOSE')) {
            echo "ok   $name\n$text\n";
        }

        $out = [];
        array_map('unlink', glob("$directory/*"));
        rmdir($directory);
    }
}

echo "$count examples, $failed failed.\n";
exit($failed === 0 ? 0 : 1);
