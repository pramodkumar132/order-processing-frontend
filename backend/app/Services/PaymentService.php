<?php

namespace App\Services;

use App\Exceptions\SimulatedStepFailure;
use App\Models\Order;
use App\Models\Svc\Payment;
use App\Saga\Step;
use App\Services\Contracts\StepService;

class PaymentService implements StepService
{
    public function do(Order $order): void
    {
        if (Step::shouldFailDo(Step::CHARGE_PAYMENT, $order->fail_at)) {
            throw new SimulatedStepFailure("Payment service: charge forced to fail for {$order->order_id}");
        }

        Payment::firstOrCreate(
            ['order_id' => $order->order_id],
            ['amount' => $order->amount, 'status' => 'charged']
        );
    }

    public function undo(Order $order): void
    {
        if (Step::shouldFailUndo(Step::CHARGE_PAYMENT, $order->comp_fail_at)) {
            throw new SimulatedStepFailure("Payment service: refund forced to fail for {$order->order_id}");
        }

        $payment = Payment::where('order_id', $order->order_id)->first();

        if (! $payment || $payment->status === 'refunded') {
            return;
        }

        $payment->update(['status' => 'refunded']);
    }
}
