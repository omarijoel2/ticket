<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->timestamp('first_played_at')->nullable()->after('balance');
            $table->boolean('reminders_enabled')->default(true)->after('first_played_at');
            $table->timestamp('reminder_last_sent_at')->nullable()->after('reminders_enabled');
        });

        // Backfill the first-play time for existing players from their earliest play.
        DB::statement('UPDATE players SET first_played_at = (SELECT MIN(plays.created_at) FROM plays WHERE plays.player_id = players.id) WHERE first_played_at IS NULL');
    }

    public function down(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->dropColumn(['first_played_at', 'reminders_enabled', 'reminder_last_sent_at']);
        });
    }
};
