<?php

namespace App\Console\Commands;

use App\Jobs\RunOrderSaga;
use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Streams orders_bulk.csv line by line (never loads the file into memory) so
 * memory use stays flat no matter how large the file grows. Rows are batched
 * (default 500) purely to cut down on query round-trips; existing order_ids
 * are skipped via a bulk lookup before insert, which is what makes re-running
 * the same file a no-op for rows already imported — requirement: "re-load
 * the same file does not create duplicate orders."
 */
class ImportOrders extends Command
{
    protected $signature = 'orders:import {path} {--chunk=500}';

    protected $description = 'Stream-import orders from a CSV file (order_id,sku,qty,amount,fail_at,comp_fail_at)';

    public function handle(): int
    {
        $path = $this->argument('path');

        if (! is_readable($path)) {
            $this->error("File not readable: {$path}");

            return self::FAILURE;
        }

        $chunkSize = (int) $this->option('chunk');
        $handle = fopen($path, 'r');
        $header = fgetcsv($handle);

        if (! $header) {
            $this->error('Empty file');

            return self::FAILURE;
        }

        $header = array_map('trim', $header);
        $buffer = [];
        $total = 0;
        $created = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $record = array_combine($header, $row);
            $buffer[] = $record;
            $total++;

            if (count($buffer) >= $chunkSize) {
                $created += $this->flushChunk($buffer);
                $buffer = [];
                $this->output->write("\rProcessed {$total} rows, {$created} new orders...");
            }
        }

        if ($buffer) {
            $created += $this->flushChunk($buffer);
        }

        fclose($handle);

        $this->newLine();
        $this->info("Done. Read {$total} rows, imported {$created} new orders (rest already existed).");

        return self::SUCCESS;
    }

    private function flushChunk(array $rows): int
    {
        $orderIds = array_column($rows, 'order_id');

        $existing = Order::whereIn('order_id', $orderIds)->pluck('order_id')->flip();

        $now = Carbon::now();
        $newRows = [];

        foreach ($rows as $row) {
            if (isset($existing[$row['order_id']])) {
                continue;
            }

            $newRows[] = [
                'order_id' => $row['order_id'],
                'sku' => $row['sku'],
                'qty' => (int) $row['qty'],
                'amount' => $row['amount'],
                'status' => 'pending',
                'fail_at' => $row['fail_at'] !== '' ? $row['fail_at'] : null,
                'comp_fail_at' => $row['comp_fail_at'] !== '' ? $row['comp_fail_at'] : null,
                'compensation_triggered' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (! $newRows) {
            return 0;
        }

        Order::insert($newRows);

        $newOrderIds = array_column($newRows, 'order_id');

        Order::whereIn('order_id', $newOrderIds)->pluck('id')->each(function (int $id) {
            RunOrderSaga::dispatch($id);
        });

        return count($newRows);
    }
}
