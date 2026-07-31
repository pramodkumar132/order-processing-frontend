<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('step');
            $table->string('action');
            $table->string('status')->default('pending');
            $table->unsignedInteger('attempt')->default(0);
            $table->unsignedInteger('max_attempts')->default(3);
            $table->text('last_error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            // A step+direction is logged exactly once per order; retries update
            // this same row (attempt++) rather than inserting a new one — this
            // row's presence/status is also what makes step-completion checks
            // idempotent across retries and restarts.
            $table->unique(['order_id', 'step', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_steps');
    }
};
