<?php

namespace App\Jobs;

use App\Models\Order;
use App\Saga\Step;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

/**
 * Kicks off a saga for one order: flips it to in_progress and fans out all
 * four "do" steps at once. Safe to dispatch more than once for the same
 * order (e.g. a recovery sweep re-running it after a restart) — flipping to
 * in_progress only happens from 'pending', and each ExecuteStep is itself a
 * no-op if that step already finished.
 */
class RunOrderSaga implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $orderId)
    {
    }

    public function handle(): void
    {
        $order = DB::transaction(function () {
            $order = Order::where('id', $this->orderId)->lockForUpdate()->first();

            if ($order && $order->status === 'pending') {
                $order->update(['status' => 'in_progress']);
            }

            return $order;
        });

        if (! $order || in_array($order->status, ['placed', 'cancelled', 'needs_attention', 'shipped'], true)) {
            return;
        }

        foreach (Step::ALL as $step) {
            ExecuteStep::dispatch($order->id, $step, 'do');
        }
    }
}
