<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'svc_notification';

    public function up(): void
    {
        Schema::connection($this->connection)->create('notifications', function (Blueprint $table) {
            $table->id();
            // Unique constraint is the exactly-once guarantee: a row can only be
            // inserted for a given order once, no matter how many scheduler
            // instances race to claim it.
            $table->string('order_id')->unique();
            $table->timestamp('sent_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('notifications');
    }
};
