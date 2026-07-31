<?php

namespace App\Models\Svc;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $connection = 'svc_payment';

    protected $table = 'payments';

    protected $fillable = ['order_id', 'amount', 'status'];
}
