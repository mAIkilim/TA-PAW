<?php

// A separate PHP process/connection for the MySQL concurrency tests. No migrations.
use App\Models\Konser;
use App\Models\Pesanan;
use App\Models\TicketType;
use App\Services\PesananService;
use App\Services\TicketInventoryService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Tests\Support\DatabaseSafety;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
DatabaseSafety::assertSafe($app);
$job = json_decode(file_get_contents($argv[1]), true, flags: JSON_THROW_ON_ERROR);
// Capture an intentionally stale instance before the parent releases the barrier.
$category = isset($job['category']) ? TicketType::findOrFail($job['category']) : null;
touch($job['ready']);
$deadline = microtime(true) + 25;
while (! is_file($job['start'])) {
    if (microtime(true) > $deadline) {
        fwrite(STDERR, "Worker barrier timed out.\n");
        exit(2);
    }
    usleep(10000);
}

try {
    $result = match ($job['operation']) {
        'book' => (function () use ($job) {
            $order = app(PesananService::class)->buat(Konser::findOrFail($job['concert']), $job['payload']);

            return ['outcome' => 'booked', 'code' => $order->kode_pesanan];
        })(),
        'edit' => (function () use ($category, $job) {
            app(TicketInventoryService::class)->update($category, ['sisa' => $job['stock']]);

            return ['outcome' => 'edited'];
        })(),
        'delete' => ['outcome' => app(TicketInventoryService::class)->delete($category) ? 'deleted' : 'restricted'],
        'cancel' => ['outcome' => app(PesananService::class)->batal(Pesanan::findOrFail($job['order'])) ? 'cancelled' : 'unchanged'],
        default => throw new LogicException('Unknown worker operation'),
    };
    echo json_encode($result, JSON_THROW_ON_ERROR);
} catch (ValidationException $error) {
    echo json_encode(['outcome' => 'validation', 'status' => 422]);
} catch (ConflictHttpException $error) {
    echo json_encode(['outcome' => 'conflict', 'status' => 409]);
} catch (ModelNotFoundException $error) {
    echo json_encode(['outcome' => 'missing', 'status' => 404]);
} catch (Throwable $error) {
    // Never print environment, raw request details or database exceptions.
    echo json_encode(['outcome' => 'error', 'type' => get_class($error)]);
    exit(1);
}
