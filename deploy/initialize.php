<?php

declare(strict_types=1);

// Manual CLI only. Never wired into the image build or startup command.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

ini_set('display_errors', '0');
$exitCode = 1;
$connection = null;
$locked = false;

try {
    require dirname(__DIR__).'/vendor/autoload.php';
    $app = require dirname(__DIR__).'/bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();
    // Artisan reports command exceptions to the logger even with NullOutput.
    config(['logging.default' => 'null', 'app.debug' => false]);

    if (!$app->environment('production') || config('database.default') !== 'mysql') {
        throw new RuntimeException('Unsafe environment.');
    }

    $connection = Illuminate\Support\Facades\DB::connection();
    // Inspect resolved config so DB_URL cannot bypass the host/database guard.
    $config = $connection->getConfig();
    $host = $config['host'] ?? '';
    if (!is_string($host)
        || !preg_match('/\A[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.railway\.internal\z/i', $host)
        || ($config['database'] ?? '') !== 'tiketwar'
        || !empty($config['unix_socket'])
        || !empty($config['read']) || !empty($config['write'])) {
        throw new RuntimeException('Unsafe database target.');
    }

    if ($connection->selectOne('SELECT DATABASE() AS db')->db !== 'tiketwar') {
        throw new RuntimeException('Unexpected database.');
    }
    $locked = (int) $connection->selectOne("SELECT GET_LOCK('tiketwar_initialize', 0) AS acquired")->acquired === 1;
    if (!$locked) {
        throw new RuntimeException('Initialization already active.');
    }

    // A new database has no tables or views, including the migration repository.
    // Existing or partially initialized databases must never be seeded again.
    $wasEmpty = $connection->selectOne(
        'SELECT COUNT(*) AS total FROM information_schema.tables WHERE table_schema = DATABASE()'
    )->total == 0;
    if ($wasEmpty && (blank(config('admin.email')) || blank(config('admin.password')))) {
        throw new RuntimeException('Admin configuration missing.');
    }

    $output = new Symfony\Component\Console\Output\NullOutput();
    if ($kernel->call('migrate', ['--force' => true, '--no-interaction' => true], $output) !== 0) {
        throw new RuntimeException('Migration failed.');
    }

    if ($wasEmpty) {
        // Recheck every application table after migrations, before any seed write.
        $tables = $connection->select(
            'SELECT table_name AS name FROM information_schema.tables WHERE table_schema = DATABASE()'
        );
        foreach ($tables as $table) {
            if ($table->name !== 'migrations' && $connection->table($table->name)->exists()) {
                throw new RuntimeException('Database no longer empty.');
            }
        }
        $connection->transaction(function () use ($kernel, $output): void {
            if ($kernel->call('db:seed', ['--force' => true, '--no-interaction' => true], $output) !== 0) {
                throw new RuntimeException('Seeding failed.');
            }
        });
    }
    fwrite(STDOUT, $wasEmpty ? "Initialization completed.\n" : "Migrations completed; seeding skipped.\n");
    $exitCode = 0;
} catch (Throwable) {
    // Do not expose exception messages: SQL/connection errors may contain secrets.
    fwrite(STDERR, "Initialization stopped. Verify production target, configuration and database state.\n");
} finally {
    if ($locked && $connection !== null) {
        try {
            $connection->selectOne("SELECT RELEASE_LOCK('tiketwar_initialize')");
        } catch (Throwable) {
            $exitCode = 1;
        }
    }
}
exit($exitCode);
