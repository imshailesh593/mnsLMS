<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pending_razorpay_orders', function (Blueprint $table) {
            $table->id();
            $table->string('razorpay_order_id')->unique();
            $table->unsignedBigInteger('user_id');
            $table->json('payment_details');
            $table->string('identifier')->default('razorpay');
            $table->enum('status', ['pending', 'fulfilled', 'failed'])->default('pending');
            $table->string('razorpay_payment_id')->nullable();
            $table->timestamps();

            $table->index(['razorpay_order_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pending_razorpay_orders');
    }
};
