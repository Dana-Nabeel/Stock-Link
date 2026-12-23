<?php

use Symfony\Component\Process\Process;

/*
 * ADR-0003: environment files live in the folder named by STOCKLINK_ENV_PATH, outside the repository.
 * Each case boots artisan in a child process, so the test controls exactly which variables it sees.
 */

function runArtisan(array $env): Process
{
    // A child process inherits every parent variable unless it is set to false: drop the parent's APP_* and
    // STOCKLINK_* values (PHPUnit sets APP_ENV=testing) so only $env decides what the child sees.
    $parentKeys = array_keys(getenv() + $_ENV + $_SERVER);
    $cleared = [];
    foreach ($parentKeys as $key) {
        if (is_string($key) && (str_starts_with($key, 'APP_') || str_starts_with($key, 'STOCKLINK_'))) {
            $cleared[$key] = false;
        }
    }

    $process = new Process([PHP_BINARY, 'artisan', 'about', '--only=environment', '--json'], dirname(__DIR__, 3), $env + $cleared);
    $process->run();

    return $process;
}

test('sec_adr0003_env_path_required', function () {
    $process = runArtisan(['STOCKLINK_ENV_PATH' => false]);

    expect($process->isSuccessful())->toBeFalse()
        ->and($process->getOutput().$process->getErrorOutput())->toContain('STOCKLINK_ENV_PATH');
});

test('sec_adr0003_env_path_must_exist', function () {
    $process = runArtisan(['STOCKLINK_ENV_PATH' => sys_get_temp_dir().DIRECTORY_SEPARATOR.'stocklink-missing-'.bin2hex(random_bytes(6))]);

    expect($process->isSuccessful())->toBeFalse()
        ->and($process->getOutput().$process->getErrorOutput())->toContain('STOCKLINK_ENV_PATH');
});

test('sec_adr0003_env_file_read_from_env_path', function () {
    $folder = sys_get_temp_dir().DIRECTORY_SEPARATOR.'stocklink-env-'.bin2hex(random_bytes(6));
    mkdir($folder);
    file_put_contents($folder.DIRECTORY_SEPARATOR.'.env', "APP_NAME=StockLink\nAPP_ENV=adr0003-check\n");

    try {
        $process = runArtisan(['STOCKLINK_ENV_PATH' => $folder]);
    } finally {
        unlink($folder.DIRECTORY_SEPARATOR.'.env');
        rmdir($folder);
    }

    expect($process->isSuccessful())->toBeTrue()
        ->and($process->getOutput())->toContain('adr0003-check');
});
