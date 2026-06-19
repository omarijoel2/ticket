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
        Schema::create('b2c_payments', function (Blueprint $table) {
            $table->id();
            $table->integer('msisdn');
            $table->foreignId('player_id');
            $table->string('conversation_id',40);
            $table->integer('amount');
            $table->string('receiver_party_public_name',100)->nullable();
            $table->string('originator_conversation_id',40);
            $table->string('transaction_id',20)->nullable();
            $table->integer('response_code');
            $table->string('response_description',50);
            $table->boolean('status')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('b2c_payments');
    }
};
