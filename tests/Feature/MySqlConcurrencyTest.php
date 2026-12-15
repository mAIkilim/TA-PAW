<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use App\Models\TicketType;
use App\Services\PesananService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Symfony\Component\Process\Process;
use Tests\Support\CreatesBookingFixtures;
use Tests\Support\DatabaseSafety;
use Tests\TestCase;

class MySqlConcurrencyTest extends TestCase
{
    use DatabaseMigrations, CreatesBookingFixtures;

    protected function beforeRefreshingDatabase(): void
    {
        if (config('database.default') !== 'mysql') {
            $this->markTestSkipped('Real multi-process locking requires tests/run-mysql.php and its new disposable MySQL database.');
        }
        DatabaseSafety::assertSafe($this->app);
    }

    private function race(array $jobs): array
    {
        $directory = sys_get_temp_dir().'/tiketwar-race-'.bin2hex(random_bytes(8));
        mkdir($directory);
        $start = $directory.'/start';
        $processes = [];
        try {
            foreach ($jobs as $i => $job) {
                $job += ['start' => $start, 'ready' => "$directory/ready-$i"];
                $path = "$directory/job-$i.json";
                file_put_contents($path, json_encode($job, JSON_THROW_ON_ERROR));
                $process = new Process([PHP_BINARY, base_path('tests/Support/booking-worker.php'), $path], base_path(), ['APP_ENV' => 'testing']);
                $process->setTimeout(40);
                $process->start();
                $processes[] = $process;
            }
            $deadline = microtime(true) + 30;
            do {
                $ready = count(glob($directory.'/ready-*'));
                if ($ready === count($jobs)) {
                    break;
                }
                foreach ($processes as $process) {
                    if (! $process->isRunning()) {
                        $this->fail('Worker failed before barrier: '.$process->getOutput().$process->getErrorOutput());
                    }
                }
                usleep(10000);
            } while (microtime(true) < $deadline);
            $this->assertSame(count($jobs), $ready, 'All workers must establish independent connections before release');
            touch($start);
            $results = [];
            foreach ($processes as $process) {
                $process->wait();
                $this->assertSame(0, $process->getExitCode(), $process->getOutput().$process->getErrorOutput());
                $results[] = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
            }

            return $results;
        } finally {
            foreach ($processes as $process) {
                if ($process->isRunning()) {
                    $process->stop();
                }
            }
            // Only files created in this random fixture directory; no recursive delete.
            foreach (glob($directory.'/*') as $path) {
                unlink($path);
            }
            rmdir($directory);
        }
    }

    public function test_same_key_concurrent_requests_create_one_order_and_one_deduction(): void
    {
        [$concert, $category] = $this->concert();
        $job = ['operation' => 'book', 'concert' => $concert->id, 'payload' => $this->payload($category)];
        $results = $this->race([$job, $job, $job, $job]);
        $this->assertSame(['booked'], array_values(array_unique(array_column($results, 'outcome'))));
        $this->assertCount(1, array_unique(array_column($results, 'code')));
        $this->assertDatabaseCount('pesanans', 1);
        $this->assertSame(8, $category->fresh()->sisa);
        $this->assertSame(8, $concert->fresh()->sisa);
    }

    public function test_different_keys_cannot_oversell_last_tickets(): void
    {
        [$concert, $category] = $this->concert(3);
        $results = $this->race([
            ['operation' => 'book', 'concert' => $concert->id, 'payload' => $this->payload($category)],
            ['operation' => 'book', 'concert' => $concert->id, 'payload' => $this->payload($category)],
        ]);
        $outcomes = array_column($results, 'outcome'); sort($outcomes);
        $this->assertSame(['booked', 'validation'], $outcomes);
        $this->assertDatabaseCount('pesanans', 1);
        $this->assertSame(1, $category->fresh()->sisa);
        $this->assertSame(1, $concert->fresh()->sisa);
    }

    public function test_global_same_key_different_concerts_resolve_unique_conflict_safely(): void
    {
        [$concert, $category] = $this->concert();
        [$other, $otherCategory] = $this->concert();
        $payload = $this->payload($category);
        $otherPayload = $this->payload($otherCategory, key: $payload['action_key']);
        $results = $this->race([
            ['operation' => 'book', 'concert' => $concert->id, 'payload' => $payload],
            ['operation' => 'book', 'concert' => $other->id, 'payload' => $otherPayload],
        ]);
        $outcomes = array_column($results, 'outcome'); sort($outcomes);
        $this->assertSame(['booked', 'conflict'], $outcomes);
        $this->assertDatabaseCount('pesanans', 1);
        $this->assertSame(18, $category->fresh()->sisa + $otherCategory->fresh()->sisa);
    }

    public function test_booking_and_stale_admin_edit_keep_aggregate_consistent(): void
    {
        [$concert, $category] = $this->concert();
        $results = $this->race([
            ['operation' => 'book', 'concert' => $concert->id, 'payload' => $this->payload($category)],
            ['operation' => 'edit', 'category' => $category->id, 'stock' => 9],
        ]);
        $this->assertSame(['booked', 'edited'], array_column($results, 'outcome'));
        $this->assertContains($category->fresh()->sisa, [7, 9]);
        $this->assertSame($category->fresh()->sisa, $concert->fresh()->sisa);
        $this->assertDatabaseCount('pesanans', 1);
    }

    public function test_booking_and_deletion_race_never_orphans_an_order(): void
    {
        [$concert, $category] = $this->concert();
        $results = $this->race([
            ['operation' => 'book', 'concert' => $concert->id, 'payload' => $this->payload($category)],
            ['operation' => 'delete', 'category' => $category->id],
        ]);
        if ($results[0]['outcome'] === 'booked') {
            $this->assertSame('restricted', $results[1]['outcome']);
            $this->assertDatabaseCount('pesanans', 1);
            $this->assertSame($category->id, Pesanan::firstOrFail()->ticket_type_id);
            $this->assertSame(8, $concert->fresh()->sisa);
        } else {
            $this->assertSame('validation', $results[0]['outcome']);
            $this->assertSame('deleted', $results[1]['outcome']);
            $this->assertDatabaseCount('pesanans', 0);
            $this->assertNull(TicketType::find($category->id));
            $this->assertSame(0, $concert->fresh()->sisa);
        }
    }

    public function test_concurrent_cancellation_restores_stock_once(): void
    {
        [$concert, $category] = $this->concert();
        $order = app(PesananService::class)->buat($concert, $this->payload($category));
        $job = ['operation' => 'cancel', 'order' => $order->id];
        $results = $this->race([$job, $job]);
        $outcomes = array_column($results, 'outcome'); sort($outcomes);
        $this->assertSame(['cancelled', 'unchanged'], $outcomes);
        $this->assertSame(10, $category->fresh()->sisa);
        $this->assertSame(10, $concert->fresh()->sisa);
    }
}
