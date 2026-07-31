<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'svc_inventory';

    public function up(): void
    {
        Schema::connection($this->connection)->create('inventory', function (Blueprint $table) {
            $table->id();
            $table->string('sku')->unique();
            $table->unsignedBigInteger('available_qty');
            $table->timestamps();
        });

        Schema::connection($this->connection)->create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('order_id')->unique();
            $table->string('sku');
            $table->unsignedInteger('qty');
            $table->string('status')->default('reserved'); // reserved|released
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('reservations');
        Schema::connection($this->connection)->dropIfExists('inventory');
    }
};
