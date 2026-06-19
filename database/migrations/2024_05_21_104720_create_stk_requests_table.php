<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('stk_requests', function (Blueprint $table) {
            $table->id();
            $table->integer("phone_number");
            $table->integer("amount");
            $table->smallInteger('response_code');
            $table->smallInteger('result_code')->nullable();
            $table->string('mpesa_receipt_number',40)->nullable();
            $table->string('merchant_request_id',50);
            $table->string('checkout_request_id',50);
            $table->string('response_description',50);
            $table->string('result_description',50)->nullable();
            $table->string('customer_message',40);
            $table->boolean('paid')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stk_requests');
    }
};
