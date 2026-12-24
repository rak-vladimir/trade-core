<?php

use App\Models\Order;
use App\Services\Sales\OrderService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Validation\ValidationException;

$root = dirname(__DIR__, 2);

require $root . '/vendor/autoload.php';

$app = require $root . '/bootstrap/app.php';

$app->make(Kernel::class)->bootstrap();

try {
    $order = Order::query()->findOrFail((int)$argv[1]);

    app(OrderService::class)->confirm($order);

    echo json_encode([
        'status' => 'succeeded',
    ], JSON_THROW_ON_ERROR);
} catch (ValidationException $exception) {
    echo json_encode([
        'status' => 'rejected',
        'errors' => $exception->errors(),
    ], JSON_THROW_ON_ERROR);
} catch (Throwable $exception) {
    fwrite(STDERR, (string)$exception);

    exit(1);
}
