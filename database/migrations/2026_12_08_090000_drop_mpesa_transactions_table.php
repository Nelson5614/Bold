<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Payments moved from M-Pesa to iVeri Lite; card results are kept on payments.callback_data
    public function up(): void
    {
        Schema::dropIfExists('mpesa_transactions');
    }

    public function down(): void
    {
        Schema::create('mpesa_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_id')->unique();
            $table->foreignId('order_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('phone_number');
            $table->decimal('amount', 10, 2);
            $table->string('status')->default('pending');
            $table->json('response_data')->nullable();
            $table->timestamps();
        });
    }
};
