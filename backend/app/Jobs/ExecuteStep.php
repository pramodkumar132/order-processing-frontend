<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\OrderStep;
use App\Saga\SagaCoordinator;
use App\Saga\StepRegistry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Runs one step (do or undo) for one order, with in-process retry + backoff,
 * and reports every attempt into order_steps. This is intentionally its own
 * queued job (rather than a method called inline) so that the four do-steps
 * of one order — and the steps of many different orders — genuinely run
 * concurrently across queue worker processes, not just concurrently via
 * async I/O in a single process.
 */
class ExecuteStep implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1; // retries are handled inside handle(), not by the queue

    public function __construct(
        public int $orderId,
        public string $step,
        public string $action, // 'do' | 'undo'
    ) {
    }

    public function handle(): void
    {
        $order = Order::find($this->orderId);

        if (! $order) {
            return;
        }

        $maxAttempts = config('saga.step_max_attempts');

        $orderStep = OrderStep::firstOrCreate(
            ['order_id' => $order->id, 'step' => $this->step, 'action' => $this->action],
            ['status' => 'pending', 'max_attempts' => $maxAttempts]
        );

        if (in_array($orderStep->status, ['success', 'failed'], true)) {
            // Already terminal — a duplicate/late delivery of this same job.
            // Just make sure the saga's overall state reflects it and stop.
            self::cacheStepStatus($order->id, $this->step, $this->action, $orderStep->status);
            SagaCoordinator::advance($order->id);

            return;
        }

        $orderStep->update(['status' => 'running']);

        $service = StepRegistry::serviceFor($this->step);
        $retryDelayMs = config('saga.step_retry_delay_ms');
        $timeoutSeconds = config('saga.step_timeout_seconds');

        $succeeded = false;
        $lastError = null;

        while ($orderStep->attempt < $maxAttempts) {
            $orderStep->increment('attempt');
            $orderStep->update(['started_at' => now()]);

            $start = microtime(true);

            try {
                if ($this->action === 'do') {
                    $service->do($order);
                } else {
                    $service->undo($order);
                }

                $elapsed = microtime(true) - $start;

                if ($elapsed > $timeoutSeconds) {
                    throw new \RuntimeException(sprintf('Step exceeded time limit (%.2fs > %ds)', $elapsed, $timeoutSeconds));
                }

                $succeeded = true;
                break;
            } catch (Throwable $e) {
                $lastError = $e->getMessage();
                Log::warning("Saga step failed [order={$order->order_id} step={$this->step} action={$this->action} attempt={$orderStep->attempt}]: {$lastError}");

                if ($orderStep->attempt < $maxAttempts) {
                    usleep($retryDelayMs * 1000);
                }
            }
        }

        $orderStep->update([
            'status' => $succeeded ? 'success' : 'failed',
            'last_error' => $succeeded ? null : $lastError,
            'finished_at' => now(),
        ]);

        self::cacheStepStatus($order->id, $this->step, $this->action, $succeeded ? 'success' : 'failed');

        SagaCoordinator::advance($order->id);
    }

    /**
     * Write-through cache for "has step X been done for order Y" lookups —
     * an optimization layer in front of order_steps, not a source of truth.
     * Swap CACHE_STORE=redis in .env for a real fast-lookup backend; the key
     * shape stays the same either way.
     */
    public static function cacheStepStatus(int $orderId, string $step, string $action, string $status): void
    {
        Cache::put("step:{$orderId}:{$step}:{$action}", $status, now()->addMinutes(10));
    }

    public static function cachedStepStatus(int $orderId, string $step, string $action): ?string
    {
        return Cache::get("step:{$orderId}:{$step}:{$action}");
    }
}
