<?php

// Creates a NEW disposable schema; never resets or drops a pre-existing database.
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\Support\DatabaseSafety;

$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if ($app->configurationIsCached() || config('database.default') !== 'mysql') {
    fwrite(STDERR, "BLOCKED: requires uncached local MySQL configuration.\n");
    exit(2);
}

$connection = DB::connection();
$config = $connection->getConfig();
$name = 'tiketwar_phase2_test_'.bin2hex(random_bytes(6));
$token = bin2hex(random_bytes(32));
$markerPath = tempnam(sys_get_temp_dir(), 'tiketwar-test-');
$created = false;
$exitCode = 2;
try {
    if ($connection->selectOne('SELECT COUNT(*) AS n FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?', [$name])->n) {
        throw new RuntimeException('Disposable name already exists; refusing to reuse it.');
    }
    $connection->statement("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $created = true;
    $testConfig = array_replace($config, ['database' => $name]);
    file_put_contents($markerPath, json_encode([
        'database' => $name, 'workspace' => realpath($root),
        'identity' => DatabaseSafety::identity($testConfig), 'token_hash' => hash('sha256', $token),
    ], JSON_THROW_ON_ERROR));
    $env = [
        'APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => $name,
        'DB_HOST' => (string) $config['host'], 'DB_PORT' => (string) $config['port'],
        'DB_USERNAME' => (string) $config['username'], 'DB_PASSWORD' => (string) $config['password'],
        'DB_SOCKET' => (string) ($config['unix_socket'] ?? ''), 'DB_URL' => '',
        'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync',
        'TIKETWAR_TEST_DATABASE' => $name, 'TIKETWAR_TEST_MARKER' => $markerPath,
        'TIKETWAR_TEST_TOKEN' => $token,
    ];
    echo "Provisioned NEW disposable MySQL database: $name\n";
    $process = new Process([PHP_BINARY, $root.'/vendor/bin/phpunit', '--configuration', $root.'/phpunit.xml', '--do-not-cache-result', ...array_slice($argv, 1)], $root, $env);
    $process->setTimeout(240);
    $exitCode = $process->run(fn ($type, $output) => print($output));
} catch (Throwable $error) {
    // Do not print connection strings, environment, passwords, or raw SQL exceptions.
    fwrite(STDERR, 'MySQL test runner blocked/failed: '.get_class($error).". See the isolated test output when available.\n");
} finally {
    $marker = is_file($markerPath) ? json_decode(file_get_contents($markerPath), true) : null;
    if ($created && preg_match('/^tiketwar_phase2_test_[a-f0-9]{12}$/D', $name)
        && ($marker['database'] ?? '') === $name
        && hash_equals($marker['token_hash'] ?? '', hash('sha256', $token))) {
        $connection->statement("DROP DATABASE `$name`");
        echo "Removed only the newly provisioned disposable database.\n";
    }
    if (is_file($markerPath)) {
        unlink($markerPath);
    }
}
exit($exitCode);
