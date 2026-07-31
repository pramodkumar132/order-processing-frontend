<?php

namespace App\Models\Svc;

use Illuminate\Database\Eloquent\Model;

/** Order service's own record — deliberately separate from the coordinator's App\Models\Order. */
class OrderRecord extends Model
{
    protected $connection = 'svc_order';

    protected $table = 'orders';

    protected $fillable = ['order_id', 'status'];
}
