<?php

namespace App\Services;

use App\Exceptions\SimulatedStepFailure;
use App\Models\Order;
use App\Models\Svc\InventoryItem;
use App\Models\Svc\Reservation;
use App\Saga\Step;
use App\Services\Contracts\StepService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InventoryService implements StepService
{
    public function do(Order $order): void
    {
        if (Step::shouldFailDo(Step::RESERVE_INVENTORY, $order->fail_at)) {
            throw new SimulatedStepFailure("Inventory service: reservation forced to fail for {$order->order_id}");
        }

        if (Reservation::where('order_id', $order->order_id)->exists()) {
            return; // already reserved — idempotent no-op
        }

        DB::connection('svc_inventory')->transaction(function () use ($order) {
            $item = InventoryItem::where('sku', $order->sku)->lockForUpdate()->first();

            if (! $item || $item->available_qty < $order->qty) {
                throw new RuntimeException("Inventory service: insufficient stock for {$order->sku}");
            }

            // Re-check under the lock: a concurrent duplicate call may have
            // inserted the reservation between the exists() check above and
            // this transaction starting.
            if (Reservation::where('order_id', $order->order_id)->exists()) {
                return;
            }

            $item->decrement('available_qty', $order->qty);

            Reservation::create([
                'order_id' => $order->order_id,
                'sku' => $order->sku,
                'qty' => $order->qty,
                'status' => 'reserved',
            ]);
        });
    }

    public function undo(Order $order): void
    {
        if (Step::shouldFailUndo(Step::RESERVE_INVENTORY, $order->comp_fail_at)) {
            throw new SimulatedStepFailure("Inventory service: release forced to fail for {$order->order_id}");
        }

        DB::connection('svc_inventory')->transaction(function () use ($order) {
            $reservation = Reservation::where('order_id', $order->order_id)->lockForUpdate()->first();

            if (! $reservation || $reservation->status === 'released') {
                return;
            }

            InventoryItem::where('sku', $reservation->sku)->lockForUpdate()->increment('available_qty', $reservation->qty);
            $reservation->update(['status' => 'released']);
        });
    }
}
