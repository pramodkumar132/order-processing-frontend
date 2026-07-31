<?php

namespace App\Saga;

use App\Jobs\ExecuteStep;
use App\Models\Order;
use App\Models\OrderStep;
use Illuminate\Support\Facades\DB;

/**
 * The join/barrier for a saga. Called after every step attempt finishes
 * (success or terminal failure). Re-derives the order's next state purely
 * from what's in `orders` + `order_steps` — nothing is kept in memory — so
 * calling this twice for the same state, from two processes, or after a
 * restart, always converges to the same decision.
 */
final class SagaCoordinator
{
    public static function advance(int $orderId): void
    {
        DB::transaction(function () use ($orderId) {
            $order = Order::where('id', $orderId)->lockForUpdate()->first();

            if (! $order) {
                return;
            }

            // Already at a terminal state — nothing left to decide.
            if (in_array($order->status, ['placed', 'cancelled', 'needs_attention', 'shipped'], true)) {
                return;
            }

            $steps = OrderStep::where('order_id', $orderId)->get()
                ->keyBy(fn (OrderStep $s) => "{$s->step}:{$s->action}");

            $doStatus = fn (string $step) => $steps->get("{$step}:do")?->status ?? 'pending';
            $undoStatus = fn (string $step) => $steps->get("{$step}:undo")?->status ?? 'pending';

            $doStatuses = collect(Step::ALL)->map($doStatus);

            // Wait for every do-step to reach a terminal state before deciding
            // anything. Steps run concurrently and can finish in any order —
            // deciding "no compensation needed" or "these are the steps to
            // compensate" from a partial view would race with slower steps
            // that haven't reported in yet (verified by testing: a fast
            // failure was triggering compensation before slower sibling
            // steps had even run, both skipping needed undos and, separately,
            // closing the order out before a still-pending success could be
            // accounted for).
            if (! $doStatuses->every(fn ($s) => in_array($s, ['success', 'failed'], true))) {
                return;
            }

            if ($doStatuses->every(fn ($s) => $s === 'success')) {
                $order->update(['status' => 'placed']);

                return;
            }

            $requiredUndoSteps = collect(Step::ALL)->filter(fn ($step) => $doStatus($step) === 'success');

            if (! $order->compensation_triggered) {
                $order->update(['compensation_triggered' => true]);

                if ($requiredUndoSteps->isEmpty()) {
                    $order->update(['status' => 'cancelled']);

                    return;
                }

                $order->update(['status' => 'cancelling']);

                foreach ($requiredUndoSteps as $step) {
                    ExecuteStep::dispatch($order->id, $step, 'undo');
                }

                return;
            }

            if ($requiredUndoSteps->isEmpty()) {
                $order->update(['status' => 'cancelled']);

                return;
            }

            $undoStatuses = $requiredUndoSteps->map($undoStatus);

            if ($undoStatuses->every(fn ($s) => $s === 'success')) {
                $order->update(['status' => 'cancelled']);

                return;
            }

            if ($undoStatuses->contains('failed')) {
                $order->update(['status' => 'needs_attention']);

                return;
            }

            // Undos still pending/running — wait for the next advance() call.
        });
    }
}
