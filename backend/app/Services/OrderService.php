<?php

namespace App\Services;

use App\Exceptions\SimulatedStepFailure;
use App\Models\Order;
use App\Models\Svc\OrderRecord;
use App\Saga\Step;
use App\Services\Contracts\StepService;

class OrderService implements StepService
{
    public function do(Order $order): void
    {
        if (Step::shouldFailDo(Step::CREATE_ORDER, $order->fail_at)) {
            throw new SimulatedStepFailure("Order service: create order forced to fail for {$order->order_id}");
        }

        // firstOrCreate keyed on the unique order_id column is what makes this
        // safe to call twice (duplicate queue delivery, a retry after a lost
        // reply, two workers racing) — only the first call actually inserts.
        OrderRecord::firstOrCreate(
            ['order_id' => $order->order_id],
            ['status' => 'created']
        );
    }

    public function undo(Order $order): void
    {
        if (Step::shouldFailUndo(Step::CREATE_ORDER, $order->comp_fail_at)) {
            throw new SimulatedStepFailure("Order service: cancel order forced to fail for {$order->order_id}");
        }

        $record = OrderRecord::where('order_id', $order->order_id)->first();

        if (! $record || $record->status === 'cancelled') {
            return;
        }

        $record->update(['status' => 'cancelled']);
    }
}
