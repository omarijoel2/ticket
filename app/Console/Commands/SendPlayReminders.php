<?php

namespace App\Console\Commands;

use App\Jobs\OutgoingMessage;
use App\Models\player;
use App\Models\ReminderSetting;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class SendPlayReminders extends Command
{
    protected $signature = 'reminders:send-play';

    protected $description = 'Send a daily SMS reminder to each player at the same time of day they first played.';

    public function handle(): int
    {
        $config = ReminderSetting::query()->latest('id')->first();

        if (! $config || ! $config->is_active || blank($config->message)) {
            $this->info('Play reminders are disabled or no message is configured. Skipping.');

            return self::SUCCESS;
        }

        $now = Carbon::now();
        $hm = $now->format('H:i');
        $windowStart = $hm . ':00';
        $windowEnd = $hm . ':59';
        $today = $now->toDateString();

        $sent = 0;

        player::query()
            ->whereNotNull('first_played_at')
            ->where('reminders_enabled', true)
            ->whereTime('first_played_at', '>=', $windowStart)
            ->whereTime('first_played_at', '<=', $windowEnd)
            ->where(function ($query) use ($today) {
                $query->whereNull('reminder_last_sent_at')
                    ->orWhereDate('reminder_last_sent_at', '<', $today);
            })
            ->chunkById(200, function ($players) use ($config, $today, &$sent) {
                foreach ($players as $player) {
                    $claimed = player::query()
                        ->whereKey($player->getKey())
                        ->where(function ($query) use ($today) {
                            $query->whereNull('reminder_last_sent_at')
                                ->orWhereDate('reminder_last_sent_at', '<', $today);
                        })
                        ->update(['reminder_last_sent_at' => now()]);

                    if (! $claimed) {
                        continue;
                    }

                    $message = $this->renderMessage($config->message, $player);
                    OutgoingMessage::dispatch('vas', $message, $player->number);
                    $sent++;
                }
            });

        $this->info("Queued {$sent} play reminder(s) for {$hm}.");

        return self::SUCCESS;
    }

    private function renderMessage(string $template, player $player): string
    {
        return strtr($template, [
            '{number}' => $player->number,
            '{first_time}' => optional($player->first_played_at)->format('g:i A'),
            '{date}' => now()->format('d M Y'),
        ]);
    }
}
