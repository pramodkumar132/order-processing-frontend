<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_id')->unique();
            $table->string('sku');
            $table->unsignedInteger('qty');
            $table->decimal('amount', 12, 2);
            $table->string('status')->default('pending');
            // Which step (if any) the CSV marks to fail on purpose, and which
            // undo (if any) to fail on purpose. Passed through to the service
            // calls; not a real-world field, just how the assignment's fixture
            // data drives demo failures.
            $table->string('fail_at')->nullable();
            $table->string('comp_fail_at')->nullable();
            $table->boolean('compensation_triggered')->default(false);
            $table->timestamp('shipped_at')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
