<?php

namespace App\Console\Commands;

use App\Models\Svc\InventoryItem;
use Illuminate\Console\Command;

class SeedInventory extends Command
{
    protected $signature = 'inventory:seed {path}';

    protected $description = 'Load starting stock into the Inventory service (sku,available_qty CSV)';

    public function handle(): int
    {
        $path = $this->argument('path');

        if (! is_readable($path)) {
            $this->error("File not readable: {$path}");

            return self::FAILURE;
        }

        $handle = fopen($path, 'r');
        fgetcsv($handle); // header
        $count = 0;

        while (($row = fgetcsv($handle)) !== false) {
            [$sku, $qty] = $row;

            InventoryItem::updateOrCreate(
                ['sku' => $sku],
                ['available_qty' => (int) $qty]
            );

            $count++;
        }

        fclose($handle);

        $this->info("Seeded {$count} SKUs.");

        return self::SUCCESS;
    }
}
