<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'order_id', 'sku', 'qty', 'amount', 'status',
        'fail_at', 'comp_fail_at', 'compensation_triggered', 'shipped_at',
    ];

    protected $casts = [
        'compensation_triggered' => 'boolean',
        'shipped_at' => 'datetime',
        'amount' => 'decimal:2',
    ];

    public function steps(): HasMany
    {
        return $this->hasMany(OrderStep::class);
    }
}
