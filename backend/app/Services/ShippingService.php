<?php

namespace App\Services;

use App\Exceptions\SimulatedStepFailure;
use App\Models\Order;
use App\Models\Svc\Shipment;
use App\Saga\Step;
use App\Services\Contracts\StepService;

class ShippingService implements StepService
{
    public function do(Order $order): void
    {
        if (Step::shouldFailDo(Step::CREATE_SHIPMENT, $order->fail_at)) {
            throw new SimulatedStepFailure("Shipping service: create shipment forced to fail for {$order->order_id}");
        }

        Shipment::firstOrCreate(
            ['order_id' => $order->order_id],
            ['status' => 'created']
        );
    }

    public function undo(Order $order): void
    {
        if (Step::shouldFailUndo(Step::CREATE_SHIPMENT, $order->comp_fail_at)) {
            throw new SimulatedStepFailure("Shipping service: cancel shipment forced to fail for {$order->order_id}");
        }

        $shipment = Shipment::where('order_id', $order->order_id)->first();

        if (! $shipment || $shipment->status === 'cancelled') {
            return;
        }

        $shipment->update(['status' => 'cancelled']);
    }
}
