<?php

namespace App\Models\Svc;

use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    protected $connection = 'svc_inventory';

    protected $table = 'inventory';

    protected $fillable = ['sku', 'available_qty'];
}
