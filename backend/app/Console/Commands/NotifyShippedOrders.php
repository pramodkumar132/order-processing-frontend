<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Svc\Notification;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;

/**
 * The Notification service. Deliberately separate from the saga: it only
 * reads which orders are Shipped and owns exactly one table of its own
 * (svc_notification_db.notifications).
 *
 * Exactly-once under a job that "runs again and again" and may have several
 * instances running at once: the notifications.order_id column is unique, so
 * for each shipped order we attempt an insert *before* sending anything. If
 * the insert succeeds, this run/instance won the claim and sends. If it hits
 * the unique constraint, another run already claimed (and sent) it, so this
 * run skips it. The DB constraint — not application locking — is what makes
 * the guarantee hold under concurrent instances.
 */
class NotifyShippedOrders extends Command
{
    protected $signature = 'notify:shipped';

    protected $description = 'Send (record) exactly one notification per Shipped order';

    public function handle(): int
    {
        $sent = 0;
        $skipped = 0;

        Order::where('status', 'shipped')
            ->orderBy('id')
            ->chunkById(500, function ($orders) use (&$sent, &$skipped) {
                foreach ($orders as $order) {
                    try {
                        Notification::create([
                            'order_id' => $order->order_id,
                            'sent_at' => now(),
                        ]);
                        $sent++;
                        // "Sending" is simulated by recording the row itself, per the assignment.
                    } catch (QueryException $e) {
                        if (self::isDuplicateKey($e)) {
                            $skipped++;

                            continue;
                        }

                        throw $e;
                    }
                }
            });

        $this->info("Notified {$sent} order(s), skipped {$skipped} already-notified.");

        return self::SUCCESS;
    }

    private static function isDuplicateKey(QueryException $e): bool
    {
        return (int) $e->getCode() === 23000 || str_contains($e->getMessage(), '1062');
    }
}
