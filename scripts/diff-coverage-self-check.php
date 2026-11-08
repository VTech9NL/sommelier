<?php

declare(strict_types=1);

use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

require dirname(__DIR__).'/vendor/autoload.php';
$directory = sys_get_temp_dir().'/diff-coverage-'.bin2hex(random_bytes(6));
$filesystem = new Filesystem;
$filesystem->mkdir($directory.'/src');
$filesystem->symlink(dirname(__DIR__).'/vendor', $directory.'/vendor');
$run = static function (array $command) use ($directory): Process {
    $process = new Process($command, $directory);
    $process->run();

    return $process;
};
$check = static function (bool $condition, string $name): void {
    if (! $condition) {
        throw new RuntimeException($name);
    }
    fwrite(STDOUT, 'PASS '.$name."\n");
};
$command = [PHP_BINARY, __DIR__.'/diff-coverage.php', '--root='.$directory, '--source=src/', '--clover=coverage.xml'];
try {
    $run(['git', 'init', '-b', 'main']);
    file_put_contents($directory.'/src/Example.php', "<?php\nreturn 1;\n");
    $check($run(['git', 'add', 'src'])->isSuccessful(), 'fixture source is staged');
    $check($run(['git', '-c', 'user.name=SelfCheck', '-c', 'user.email=self-check@example.test', 'commit', '-m', 'fixture'])->isSuccessful(), 'fixture base is committed');
    $check($run($command)->isSuccessful(), 'no source changes passes without Clover');
    file_put_contents($directory.'/src/Example.php', "<?php\nreturn 2;\n");
    $check(! $run($command)->isSuccessful(), 'missing Clover fails');
    $xml = '<coverage><project><file name="'.$directory.'/src/Example.php"><line num="2" type="stmt" count="0"/></file></project></coverage>';
    file_put_contents($directory.'/coverage.xml', $xml);
    $result = $run($command);
    $check(! $result->isSuccessful() && str_contains($result->getErrorOutput(), 'src/Example.php:2 uncovered'), 'uncovered changed line fails with file and line');
    file_put_contents($directory.'/coverage.xml', str_replace('count="0"', 'count="1"', $xml));
    $check($run($command)->isSuccessful(), 'covered changed line passes');
    $run(['git', 'add', 'src']);
    $check($run($command)->isSuccessful(), 'staged source changes are checked');
    file_put_contents($directory.'/coverage.xml', '<project/>');
    $check(! $run($command)->isSuccessful(), 'invalid Clover fails');
    file_put_contents($directory.'/coverage.xml', str_replace('count="0"', 'count="1"', $xml));
    file_put_contents($directory.'/src/New.php', "<?php\nreturn 3;\n");
    $check(! $run($command)->isSuccessful(), 'untracked source missing from Clover fails');
    unlink($directory.'/src/New.php');
    file_put_contents($directory.'/src/Example.php', "<?php\nreturn 1;\n// comment\n");
    $check($run($command)->isSuccessful(), 'nonexecutable changed line passes');
    unlink($directory.'/src/Example.php');
    $check($run($command)->isSuccessful(), 'deleted source passes');
} finally {
    $filesystem->remove($directory);
}
