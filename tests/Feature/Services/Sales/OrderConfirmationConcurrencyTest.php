<?php

namespace Tests\Feature\Services\Sales;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Stock;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;
use Throwable;

class OrderConfirmationConcurrencyTest extends TestCase
{
    public function test_concurrent_order_confirmations_cannot_overreserve_stock(): void
    {
        $this->seed([
            UnitSeeder::class,
            CurrencySeeder::class,
        ]);

        $user = User::factory()->create();
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        $stock = Stock::factory()->create([
            'product_id'        => $product->id,
            'warehouse_id'      => $warehouse->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '0.0000',
        ]);

        $orders = collect(range(1, 2))
            ->map(fn() => Order::factory()->create([
                'warehouse_id' => $warehouse->id,
                'user_id'      => $user->id,
            ]));

        foreach ($orders as $order) {
            OrderItem::factory()->create([
                'order_id'    => $order->id,
                'product_id'  => $product->id,
                'quantity'    => '7.0000',
                'unit_price'  => '1.0000',
                'total_price' => '7.0000',
            ]);
        }

        $processes = [];
        $orderIds = $orders->pluck('id')->all();
        $customerIds = $orders->pluck('customer_id')->all();
        $categoryId = $product->category_id;

        try {
            DB::beginTransaction();

            // Hold the product lock until both workers reach it.
            $backendPid = (int)DB::selectOne(
                'SELECT pg_backend_pid() AS pid'
            )->pid;

            Product::query()
                ->whereKey($product->id)
                ->lockForUpdate()
                ->firstOrFail();

            foreach ($orderIds as $orderId) {
                $processes[] = Process::path(base_path())
                    ->timeout(30)
                    ->start([
                        PHP_BINARY,
                        base_path('tests/Support/order-confirmation-worker.php'),
                        (string)$orderId,
                    ]);
            }

            $this->waitForWorkersToBlock($backendPid, $processes);

            // Both workers are waiting for the same PostgreSQL lock.
            DB::commit();

            $outcomes = [];

            foreach ($processes as $process) {
                $result = $process->wait();

                $this->assertTrue(
                    $result->successful(),
                    $result->errorOutput(),
                );

                $outcomes[] = json_decode(
                    $result->output(),
                    true,
                    flags: JSON_THROW_ON_ERROR,
                );
            }

            $statuses = array_column($outcomes, 'status');
            sort($statuses);

            $this->assertSame(
                ['rejected', 'succeeded'],
                $statuses,
            );

            $rejected = collect($outcomes)
                ->firstWhere('status', 'rejected');

            $this->assertArrayHasKey(
                'items',
                $rejected['errors'],
            );

            $orderStatuses = DB::table('orders')
                ->whereIn('id', $orderIds)
                ->pluck('status')
                ->all();

            sort($orderStatuses);

            $this->assertSame(
                [
                    OrderStatus::Confirmed->value,
                    OrderStatus::Draft->value,
                ],
                $orderStatuses,
            );

            $this->assertDatabaseHas('stocks', [
                'id'                => $stock->id,
                'quantity'          => '10.0000',
                'reserved_quantity' => '7.0000',
            ]);

            $this->assertSame(
                0,
                DB::table('stock_movements')
                    ->where('product_id', $product->id)
                    ->count(),
            );
        } finally {
            foreach ($processes as $process) {
                if ($process->running()) {
                    $process->signal(SIGTERM);

                    try {
                        $process->wait();
                    } catch (Throwable) {
                        // Process may already have terminated.
                    }
                }
            }

            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            DB::table('order_items')
                ->whereIn('order_id', $orderIds)
                ->delete();

            DB::table('orders')
                ->whereIn('id', $orderIds)
                ->delete();

            DB::table('stock_movements')
                ->where('product_id', $product->id)
                ->delete();

            DB::table('stocks')
                ->where('product_id', $product->id)
                ->delete();

            DB::table('products')
                ->where('id', $product->id)
                ->delete();

            DB::table('categories')
                ->where('id', $categoryId)
                ->delete();

            DB::table('customers')
                ->whereIn('id', $customerIds)
                ->delete();

            DB::table('warehouses')
                ->where('id', $warehouse->id)
                ->delete();

            DB::table('users')
                ->where('id', $user->id)
                ->delete();
        }
    }

    private function waitForWorkersToBlock(
        int   $backendPid,
        array $processes,
    ): void
    {
        $deadline = hrtime(true) + 10_000_000_000;

        do {
            DB::select('SELECT pg_stat_clear_snapshot()');

            $blockedWorkers = (int)DB::scalar(
                <<<'SQL'
                    WITH RECURSIVE lock_chain AS (
                        SELECT
                            activity.pid AS waiting_pid,
                            blocker.pid AS blocking_pid,
                            ARRAY[activity.pid] AS path
                        FROM pg_stat_activity AS activity
                        CROSS JOIN LATERAL unnest(
                            pg_blocking_pids(activity.pid)
                        ) AS blocker(pid)
                        WHERE activity.datname = current_database()
                          AND activity.wait_event_type = 'Lock'

                        UNION ALL

                        SELECT
                            chain.waiting_pid,
                            blocker.pid,
                            chain.path || chain.blocking_pid
                        FROM lock_chain AS chain
                        CROSS JOIN LATERAL unnest(
                            pg_blocking_pids(chain.blocking_pid)
                        ) AS blocker(pid)
                        WHERE NOT chain.blocking_pid = ANY(chain.path)
                    )
                    SELECT COUNT(DISTINCT waiting_pid)
                    FROM lock_chain
                    WHERE blocking_pid = ?
                SQL,
                [$backendPid],
            );

            if ($blockedWorkers === 2) {
                return;
            }

            usleep(10_000);
        } while (hrtime(true) < $deadline);

        DB::select('SELECT pg_stat_clear_snapshot()');

        $activity = DB::select(
            <<<'SQL'
                SELECT
                    pid,
                    datname,
                    application_name,
                    state,
                    wait_event_type,
                    wait_event,
                    pg_blocking_pids(pid) AS blockers,
                    LEFT(query, 500) AS query
                FROM pg_stat_activity
                WHERE pid <> pg_backend_pid()
                ORDER BY pid
            SQL,
        );

        $processStates = collect($processes)
            ->map(fn($process, $index) => [
                'worker'  => $index,
                'pid'     => $process->id(),
                'running' => $process->running(),
                'command' => $process->command(),
                'output'  => $process->output(),
                'error'   => $process->errorOutput(),
            ])
            ->all();

        $this->fail(
            "Expected two workers blocked by parent PID {$backendPid}.\n"
            . 'Workers: ' . json_encode($processStates, JSON_PRETTY_PRINT) . "\n"
            . 'PostgreSQL activity: ' . json_encode($activity, JSON_PRETTY_PRINT),
        );
    }
}
