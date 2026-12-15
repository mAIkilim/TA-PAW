<?php

namespace Tests\Feature;

use App\Models\{ActivityLog, User};
use App\Services\PesananService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\Process;
use Tests\Support\{CreatesBookingFixtures, DatabaseSafety};
use Tests\TestCase;

class MySqlActivityConcurrencyTest extends TestCase
{
    use DatabaseMigrations, CreatesBookingFixtures;

    protected function beforeRefreshingDatabase(): void
    {
        if (config('database.default') !== 'mysql') $this->markTestSkipped('Independent activity races require the disposable MariaDB runner.');
        DatabaseSafety::assertSafe($this->app);
    }

    public static function operations(): array { return [['pay', 'order.paid', 8], ['cancel', 'order.cancelled', 10]]; }

    #[DataProvider('operations')]
    public function test_racing_admin_transitions_commit_one_activity(string $operation, string $action, int $stock): void
    {
        [$concert, $category] = $this->concert();
        $order = app(PesananService::class)->buat($concert, $this->payload($category));
        $actor = User::factory()->create();
        $directory = sys_get_temp_dir().'/tiketwar-activity-race-'.bin2hex(random_bytes(8));
        mkdir($directory); $processes = [];
        try {
            for ($i = 0; $i < 2; $i++) {
                $path = $directory.'/job-'.$i.'.json';
                file_put_contents($path, json_encode(['operation' => $operation, 'order' => $order->id, 'actor' => $actor->id,
                    'start' => $directory.'/start', 'ready' => $directory.'/ready-'.$i]));
                $process = new Process([PHP_BINARY, base_path('tests/Support/activity-worker.php'), $path], base_path(), ['APP_ENV' => 'testing']);
                $process->setTimeout(40); $process->start(); $processes[] = $process;
            }
            $deadline = microtime(true) + 30;
            do {
                $ready = count(glob($directory.'/ready-*'));
                if ($ready === 2) break;
                foreach ($processes as $process) if (! $process->isRunning()) $this->fail('Worker failed before activity barrier.');
                usleep(10000);
            } while (microtime(true) < $deadline);
            $this->assertSame(2, $ready); touch($directory.'/start');
            $results = [];
            foreach ($processes as $process) {
                $process->wait(); $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput());
                $results[] = json_decode($process->getOutput(), true)['changed'];
            }
            sort($results); $this->assertSame([false, true], $results);
            $log = ActivityLog::sole();
            $this->assertSame($action, $log->action); $this->assertSame($actor->id, $log->user_id);
            $this->assertSame($stock, $category->fresh()->sisa); $this->assertSame($stock, $concert->fresh()->sisa);
        } finally {
            foreach ($processes as $process) if ($process->isRunning()) $process->stop();
            foreach (glob($directory.'/*') as $path) unlink($path);
            rmdir($directory);
        }
    }
}
