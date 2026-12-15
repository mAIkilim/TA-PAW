<?php

// Real independent connection, authenticated fixture actor, no migrations or secrets in output.
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
\Tests\Support\DatabaseSafety::assertSafe($app);
$job = json_decode(file_get_contents($argv[1]), true, flags: JSON_THROW_ON_ERROR);
\Illuminate\Support\Facades\Auth::guard('web')->loginUsingId($job['actor']);
touch($job['ready']);
$deadline = microtime(true) + 25;
while (! is_file($job['start'])) {
    if (microtime(true) > $deadline) exit(2);
    usleep(10000);
}
try {
    $order = \App\Models\Pesanan::findOrFail($job['order']);
    $service = app(\App\Services\PesananService::class);
    $changed = $job['operation'] === 'pay' ? $service->bayar($order) : $service->batal($order);
    echo json_encode(['changed' => $changed]);
} catch (Throwable) {
    fwrite(STDERR, 'Activity fixture worker failed.');
    exit(1);
}
