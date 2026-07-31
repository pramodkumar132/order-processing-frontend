<?php

namespace App\Models\Svc;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $connection = 'svc_notification';

    protected $table = 'notifications';

    protected $fillable = ['order_id', 'sent_at'];

    protected $casts = [
        'sent_at' => 'datetime',
    ];
}
