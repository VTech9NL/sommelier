<?php

declare(strict_types=1);

use Symfony\Component\Process\Process;

require dirname(__DIR__).'/vendor/autoload.php';
chdir(dirname(__DIR__));
$processes = getenv('PEST_PROCESSES');
$processes = $processes === false || $processes === '' ? '10' : $processes;
if (! ctype_digit($processes) || (int) $processes < 1) {
    fwrite(STDERR, "PEST_PROCESSES must be a positive integer.\n");
    exit(1);
}
$extension = getenv('PCOV_EXTENSION') ?: 'tmp/pcov/pcov.so';
$worker = ['-d', 'memory_limit=3G'];
$php = [PHP_BINARY];
if (extension_loaded('pcov') || extension_loaded('xdebug')) {
    $driver = extension_loaded('pcov') ? 'PCOV' : 'Xdebug';
    if (php_ini_loaded_file() !== false) {
        $php = [...$php, '-c', php_ini_loaded_file()];
        $worker = [...$worker, '-c', php_ini_loaded_file()];
    }
} elseif (is_file($extension)) {
    $driver = 'PCOV';
    $worker = [...$worker, '-d', 'extension='.realpath($extension)];
    $php = [...$php, '-d', 'extension='.realpath($extension)];
} else {
    $driver = 'Xdebug (Herd)';
    $php = ['herd', 'coverage'];
}
fwrite(STDOUT, 'Coverage driver: '.$driver.'; processes: '.$processes."\n");
$command = [...$php, '-d', 'memory_limit=3G', 'vendor/bin/pest', '--parallel', '--processes='.$processes, '--coverage', '--exactly=100.0', '--passthru-php='.implode(' ', array_map(escapeshellarg(...), $worker))];
$process = new Process($command, env: ['XDEBUG_MODE' => 'coverage', 'LARAVEL_PARALLEL_TESTING_DROP_DATABASES' => '1', 'LARAVEL_PARALLEL_TESTING' => '1'], timeout: null);
$process->run(static function (string $type, string $output): void {
    fwrite($type === Process::ERR ? STDERR : STDOUT, $output);
});
exit($process->getExitCode() ?? 1);
