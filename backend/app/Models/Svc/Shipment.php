<?php

namespace App\Models\Svc;

use Illuminate\Database\Eloquent\Model;

class Shipment extends Model
{
    protected $connection = 'svc_shipping';

    protected $table = 'shipments';

    protected $fillable = ['order_id', 'status'];
}
