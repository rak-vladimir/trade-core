
<?php

use App\Services\Inventory\StockMovementService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Validation\ValidationException;

$root = dirname(__DIR__, 2);

require $root . '/vendor/autoload.php';

$app = require $root . '/bootstrap/app.php';

$app->make(Kernel::class)->bootstrap();

try {
    app(StockMovementService::class)->writeOff(
        (int) $argv[1],
        (int) $argv[2],
        $argv[3],
        (int) $argv[4],
    );

    echo json_encode([
        'status' => 'succeeded',
    ], JSON_THROW_ON_ERROR);
} catch (ValidationException $exception) {
    echo json_encode([
        'status' => 'rejected',
        'errors' => $exception->errors(),
    ], JSON_THROW_ON_ERROR);
} catch (Throwable $exception) {
    fwrite(STDERR, (string) $exception);

    exit(1);
}
