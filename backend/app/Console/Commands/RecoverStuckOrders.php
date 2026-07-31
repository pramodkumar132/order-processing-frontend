<?php

namespace App\Console\Commands;

use App\Jobs\ExecuteStep;
use App\Jobs\RunOrderSaga;
use App\Models\Order;
use App\Models\OrderStep;
use App\Saga\SagaCoordinator;
use App\Saga\Step;
use Illuminate\Console\Command;

/**
 * Restart-recovery sweep. If the app (or its queue workers) stopped while
 * orders were mid-saga, the in-flight queue jobs eventually become available
 * again on their own (database queue driver + job reservation timeout), so
 * this command isn't required for correctness — but it's what makes recovery
 * prompt instead of "wait for a timeout", and it also catches the case where
 * a job never made it onto the queue at all (e.g. process died between the
 * DB write and the dispatch call). It only ever re-dispatches work that is
 * still pending/running — every dispatch target is independently idempotent.
 */
class RecoverStuckOrders extends Command
{
    protected $signature = 'orders:recover {--stale-minutes=2}';

    protected $description = 'Re-dispatch saga work for orders that look stuck (crash/restart recovery)';

    public function handle(): int
    {
        $staleBefore = now()->subMinutes((int) $this->option('stale-minutes'));

        $pendingOrders = Order::where('status', 'pending')
            ->where('updated_at', '<', $staleBefore)
            ->get();

        foreach ($pendingOrders as $order) {
            RunOrderSaga::dispatch($order->id);
        }

        $inFlight = Order::whereIn('status', ['in_progress', 'cancelling'])
            ->where('updated_at', '<', $staleBefore)
            ->get();

        $redispatched = 0;

        foreach ($inFlight as $order) {
            $steps = OrderStep::where('order_id', $order->id)->get()
                ->keyBy(fn (OrderStep $s) => "{$s->step}:{$s->action}");

            $action = $order->status === 'cancelling' ? 'undo' : 'do';

            foreach (Step::ALL as $step) {
                if ($action === 'undo') {
                    $doStep = $steps->get("{$step}:do");

                    if (! $doStep || $doStep->status !== 'success') {
                        continue; // this step never succeeded, so there's nothing to undo
                    }
                }

                $row = $steps->get("{$step}:{$action}");

                if (! $row || in_array($row->status, ['pending', 'running'], true)) {
                    ExecuteStep::dispatch($order->id, $step, $action);
                    $redispatched++;
                }
            }

            // In case every step already finished but the join never ran (e.g.
            // the process died right before the last advance() call).
            SagaCoordinator::advance($order->id);
        }

        $this->info("Recovered {$pendingOrders->count()} pending order(s), re-dispatched {$redispatched} step(s) across {$inFlight->count()} in-flight order(s).");

        return self::SUCCESS;
    }
}
