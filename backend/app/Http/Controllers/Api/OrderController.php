<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\ExecuteStep;
use App\Models\Order;
use App\Models\OrderStep;
use App\Saga\Step;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->integer('per_page', 20);
        $perPage = max(1, min($perPage, 100));

        $query = Order::query()->orderByDesc('id');

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        $paginator = $query->paginate($perPage);

        $orderIds = collect($paginator->items())->pluck('id');
        $stepsByOrder = OrderStep::whereIn('order_id', $orderIds)
            ->where('action', 'do')
            ->get()
            ->groupBy('order_id');

        $data = collect($paginator->items())->map(function (Order $order) use ($stepsByOrder) {
            $doneCount = $stepsByOrder->get($order->id, collect())
                ->where('status', 'success')
                ->count();

            return [
                'order_id' => $order->order_id,
                'sku' => $order->sku,
                'qty' => $order->qty,
                'amount' => (string) $order->amount,
                'status' => $order->status,
                'steps_summary' => "{$doneCount}/".count(Step::ALL),
                'created_at' => $order->created_at?->toIso8601String(),
            ];
        });

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show(string $orderId): JsonResponse
    {
        $order = Order::where('order_id', $orderId)->firstOrFail();

        $steps = OrderStep::where('order_id', $order->id)
            ->orderBy('created_at')
            ->get()
            ->map(fn (OrderStep $s) => [
                'step' => $s->step,
                'action' => $s->action,
                'status' => $s->status,
                'attempt' => $s->attempt,
                'max_attempts' => $s->max_attempts,
                'last_error' => $s->last_error,
                'started_at' => $s->started_at?->toIso8601String(),
                'finished_at' => $s->finished_at?->toIso8601String(),
            ]);

        return response()->json([
            'order_id' => $order->order_id,
            'sku' => $order->sku,
            'qty' => $order->qty,
            'amount' => (string) $order->amount,
            'status' => $order->status,
            'fail_at' => $order->fail_at,
            'comp_fail_at' => $order->comp_fail_at,
            'created_at' => $order->created_at?->toIso8601String(),
            'updated_at' => $order->updated_at?->toIso8601String(),
            'steps' => $steps,
        ]);
    }

    public function retry(string $orderId): JsonResponse
    {
        $order = Order::where('order_id', $orderId)->firstOrFail();

        if ($order->status !== 'needs_attention') {
            return response()->json(['ok' => false, 'message' => 'Order is not in needs_attention state.'], 422);
        }

        $failedUndos = OrderStep::where('order_id', $order->id)
            ->where('action', 'undo')
            ->where('status', 'failed')
            ->get();

        foreach ($failedUndos as $stepRow) {
            $stepRow->update([
                'attempt' => 0,
                'status' => 'pending',
                'last_error' => null,
                'started_at' => null,
                'finished_at' => null,
            ]);
        }

        $order->update(['status' => 'cancelling']);

        foreach ($failedUndos as $stepRow) {
            ExecuteStep::dispatch($order->id, $stepRow->step, 'undo');
        }

        return response()->json(['ok' => true]);
    }

    public function ship(string $orderId): JsonResponse
    {
        $order = Order::where('order_id', $orderId)->firstOrFail();

        if ($order->status !== 'placed') {
            return response()->json(['ok' => false, 'message' => 'Only a Placed order can be marked Shipped.'], 422);
        }

        $order->update(['status' => 'shipped', 'shipped_at' => now()]);

        return response()->json(['ok' => true, 'status' => 'shipped']);
    }
}
