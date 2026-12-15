<?php

namespace Tests\Feature;

use RuntimeException;
use Tests\Support\DatabaseSafety;
use Tests\TestCase;

class DatabaseSafetyTest extends TestCase
{
    public function test_effective_disposable_connection_is_accepted(): void
    {
        DatabaseSafety::assertSafe($this->app);
        $this->assertTrue(true);
    }

    public function test_development_database_is_rejected_before_connecting(): void
    {
        config(['database.default' => 'mysql', 'database.connections.mysql.database' => 'tiketwar']);
        $this->expectException(RuntimeException::class);
        DatabaseSafety::assertSafe($this->app);
    }

    public function test_database_url_override_is_rejected(): void
    {
        config(['database.connections.'.config('database.default').'.url' => 'mysql://example.invalid/unsafe']);
        $this->expectException(RuntimeException::class);
        DatabaseSafety::assertSafe($this->app);
    }

    public function test_on_disk_sqlite_is_rejected(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => 'unsafe.sqlite']);
        $this->expectException(RuntimeException::class);
        DatabaseSafety::assertSafe($this->app);
    }

    public function test_non_testing_environment_is_rejected(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        $this->expectException(RuntimeException::class);
        DatabaseSafety::assertSafe($this->app);
    }

    public function test_cached_configuration_is_rejected_before_database_access(): void
    {
        $cached = \Mockery::mock(\Illuminate\Foundation\Application::class);
        $cached->shouldReceive('environment')->with('testing')->andReturn(true);
        $cached->shouldReceive('configurationIsCached')->andReturn(true);
        $this->expectException(RuntimeException::class);
        DatabaseSafety::assertSafe($cached);
    }
}
