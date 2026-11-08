<?php

declare(strict_types=1);

use Symfony\Component\Process\Process;

$options = getopt('', ['root:', 'base:', 'source:', 'test:', 'clover:', 'run']);
$root = realpath($options['root'] ?? dirname(__DIR__));
if ($root === false) {
    fwrite(STDERR, "Invalid repository root.\n");
    exit(1);
}
require $root.'/vendor/autoload.php';
chdir($root);
$base = $options['base'] ?? 'main';
$sources = (array) ($options['source'] ?? ['app/']);
$clover = $options['clover'] ?? 'tmp/diff-coverage.xml';
$git = static function (array $arguments) use ($root): string {
    return (new Process(['git', '-C', $root, ...$arguments]))->mustRun()->getOutput();
};

try {
    $diff = $git(['diff', '--no-ext-diff', '--no-color', '--unified=0', $base, '--', ...$sources]);
    $untracked = array_filter(explode("\0", $git(['ls-files', '--others', '--exclude-standard', '-z', '--', ...$sources])));
    foreach ($untracked as $path) {
        $process = new Process(['git', 'diff', '--no-index', '--no-color', '--unified=0', '--', '/dev/null', $path]);
        $process->run();
        if ($process->getExitCode() !== 1) {
            throw new RuntimeException('Cannot read untracked source: '.$path);
        }
        $diff .= $process->getOutput();
    }
    $changed = [];
    $file = null;
    foreach (explode("\n", $diff) as $line) {
        if (str_starts_with($line, '+++ b/')) {
            $file = mb_substr($line, 6);
        }
        if ($file !== null && preg_match('/^@@ .* \+(\d+)(?:,(\d+))? @@/', $line, $matches) === 1) {
            $start = (int) $matches[1];
            $count = isset($matches[2]) ? (int) $matches[2] : 1;
            for ($number = $start; $number < $start + $count; $number++) {
                $changed[$file][$number] = true;
            }
        }
    }
    $changed = array_filter($changed, static fn (string $path): bool => str_ends_with($path, '.php'), ARRAY_FILTER_USE_KEY);
    if ($changed === []) {
        fwrite(STDOUT, "Diff coverage: no changed PHP source lines.\n");
        exit(0);
    }
    if (isset($options['run'])) {
        $tests = array_filter(explode("\0", $git(['diff', '--name-only', '--diff-filter=ACMR', '-z', $base, '--', 'tests/'])));
        $extraTests = (array) ($options['test'] ?? []);
        foreach ($extraTests as $test) {
            if (! is_file($test) || ! str_ends_with($test, '.php')) {
                throw new RuntimeException('Invalid test file: '.$test);
            }
        }
        $tests = array_unique([...$tests, ...array_filter(explode("\0", $git(['ls-files', '--others', '--exclude-standard', '-z', '--', 'tests/']))), ...$extraTests]);
        $tests = array_values(array_filter($tests, static fn (string $path): bool => is_file($path) && str_ends_with($path, '.php')));
        if ($tests === []) {
            throw new RuntimeException('Changed source needs changed tests or --test=tests/path.php.');
        }
        if (! is_dir(dirname($clover))) {
            mkdir(dirname($clover), 0777, true);
        }
        if (is_file($clover)) {
            unlink($clover);
        }
        $php = extension_loaded('pcov') || extension_loaded('xdebug') ? [PHP_BINARY, ...(php_ini_loaded_file() === false ? [] : ['-c', php_ini_loaded_file()])] : ['herd', 'coverage'];
        $command = [...$php, '-d', 'memory_limit=3G', 'vendor/bin/pest', ...$tests, '--coverage-clover='.$clover];
        $process = new Process($command, $root, ['XDEBUG_MODE' => 'coverage'], timeout: null);
        $process->run(static function (string $type, string $output): void {
            fwrite($type === Process::ERR ? STDERR : STDOUT, $output);
        });
        if (! $process->isSuccessful()) {
            exit($process->getExitCode() ?? 1);
        }
    }
    if (! is_file($clover)) {
        throw new RuntimeException('Missing Clover file: '.$clover);
    }
    $xml = simplexml_load_file($clover);
    if ($xml === false || $xml->getName() !== 'coverage') {
        throw new RuntimeException('Invalid Clover file.');
    }
    $coverage = [];
    foreach ($xml->xpath('//file') as $entry) {
        $path = realpath((string) $entry['name']);
        if ($path === false || ! str_starts_with($path, $root.'/')) {
            continue;
        }
        $path = mb_substr($path, mb_strlen($root) + 1);
        $coverage[$path] ??= [];
        foreach ($entry->line as $line) {
            if ((string) $line['type'] === 'stmt') {
                $number = (int) $line['num'];
                $coverage[$path][$number] = ($coverage[$path][$number] ?? 0) + (int) $line['count'];
            }
        }
    }
    $failed = false;
    foreach ($changed as $path => $lines) {
        if (! array_key_exists($path, $coverage)) {
            fwrite(STDERR, $path.": missing from Clover; coverage cannot be proved.\n");
            $failed = true;

            continue;
        }
        foreach (array_keys($lines) as $number) {
            if (($coverage[$path][$number] ?? null) === 0) {
                fwrite(STDERR, $path.':'.$number." uncovered changed line\n");
                $failed = true;
            }
        }
    }
    fwrite(STDOUT, $failed ? "Diff coverage: FAIL\n" : "Diff coverage: PASS\n");
    exit($failed ? 1 : 0);
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage()."\n");
    exit(1);
}
