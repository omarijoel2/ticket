<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminder_settings', function (Blueprint $table) {
            $table->id();
            $table->text('message');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        DB::table('reminder_settings')->insert([
            'message' => 'Hi! Around this time you played Pick a Box. Dial *232*15# to win up to 20,000. Play now!',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('reminder_settings');
    }
};
