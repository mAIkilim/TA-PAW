<?php

namespace Tests\Support;

use Illuminate\Foundation\Application;
use RuntimeException;

final class DatabaseSafety
{
    /** Called before RefreshDatabase/DatabaseMigrations can run. */
    public static function assertSafe(Application $app): void
    {
        if (! $app->environment('testing') || $app->configurationIsCached()) {
            throw new RuntimeException('Unsafe test environment: testing and uncached configuration are required.');
        }

        $name = $app['config']->get('database.default');
        $config = $app['config']->get("database.connections.$name", []);
        if (! empty($config['url']) || ! empty($config['read']) || ! empty($config['write']) || getenv('DB_URL')) {
            throw new RuntimeException('Unsafe testing database: DB_URL and read/write overrides are forbidden.');
        }

        if ($name === 'sqlite' && ($config['database'] ?? null) === ':memory:') {
            $connection = $app['db']->connection();
            if ($connection->getPdo()->getAttribute(\PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
                throw new RuntimeException('Effective test driver is not SQLite.');
            }
            foreach ($connection->select('PRAGMA database_list') as $database) {
                if ($database->file !== '') {
                    throw new RuntimeException('Testing requires an in-memory SQLite database, never a file.');
                }
            }

            return;
        }

        $expected = getenv('TIKETWAR_TEST_DATABASE') ?: '';
        $markerPath = getenv('TIKETWAR_TEST_MARKER') ?: '';
        $token = getenv('TIKETWAR_TEST_TOKEN') ?: '';
        if ($name !== 'mysql' || ! preg_match('/^tiketwar_phase2_test_[a-f0-9]{12}$/D', $expected)
            || ($config['database'] ?? '') !== $expected || strlen($token) !== 64 || ! is_file($markerPath)) {
            throw new RuntimeException('Unsafe testing database: use SQLite :memory: or tests/run-mysql.php to provision a new disposable MySQL database.');
        }

        $marker = json_decode(file_get_contents($markerPath), true);
        $identity = self::identity($config);
        if (! is_array($marker) || ($marker['database'] ?? '') !== $expected
            || ($marker['workspace'] ?? '') !== realpath(base_path())
            || ! hash_equals($marker['identity'] ?? '', $identity)
            || ! hash_equals($marker['token_hash'] ?? '', hash('sha256', $token))) {
            throw new RuntimeException('Disposable MySQL test marker does not match the effective connection.');
        }

        $connection = $app['db']->connection();
        if ($connection->getPdo()->getAttribute(\PDO::ATTR_DRIVER_NAME) !== 'mysql') {
            throw new RuntimeException('Effective test driver is not MySQL.');
        }
        $actual = $connection->selectOne('SELECT DATABASE() AS name')->name;
        if ($actual !== $expected) {
            throw new RuntimeException('Effective MySQL database differs from the disposable allowlist.');
        }
    }

    public static function identity(array $config): string
    {
        return hash('sha256', json_encode([
            $config['driver'] ?? '', $config['host'] ?? '', (string) ($config['port'] ?? ''),
            $config['database'] ?? '', $config['unix_socket'] ?? '',
        ], JSON_THROW_ON_ERROR));
    }
}
