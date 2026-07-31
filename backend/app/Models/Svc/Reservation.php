<?php

namespace App\Models\Svc;

use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    protected $connection = 'svc_inventory';

    protected $table = 'reservations';

    protected $fillable = ['order_id', 'sku', 'qty', 'status'];
}
