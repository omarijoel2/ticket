<?php
 
namespace App\Filament\Widgets;

use App\Models\b2c_payments;
use App\Models\play;
use App\Models\player;
use App\Models\stk_request;
use App\Models\PlayerSession;
use Carbon\Carbon;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\HtmlString;
 
class StatsOverview extends BaseWidget
{
    use InteractsWithPageFilters;

    protected function getStats(): array
    {
        $user = auth()->user();
        if ($user->role){
            $incoming = stk_request::where('paid', true)
                ->whereDate('created_at', today())
                ->sum('amount');

            $outgoing = b2c_payments::where('status', true)
                ->whereDate('created_at', today())
                ->sum('amount');

            $Sessions = PlayerSession::whereDate('created_at','=',today())
                ->count();

            $balance = $incoming - $outgoing - $Sessions; // Compute balance
            return [
                Stat::make("Today's Stats", '')
                    ->description(new HtmlString(
                        'New Players: <strong>' . Player::whereDate('created_at', today())->count() . '</strong><br>'
                        . 'Sessions: <strong>' . PlayerSession::whereDate('created_at', today())->count() . '</strong><br>'
                        . 'Plays: <strong>' . play::whereDate('created_at','=',today())->count() . '</strong>'
                    )),   
                Stat::make("Payments", '')
                    ->description(new HtmlString(
                        'Incoming: <strong>' . floor($incoming) . '</strong><br>'
                        . 'Sessions: <strong>' . PlayerSession::whereDate('created_at', today())->count() . '</strong><br>'
                        . 'Winnings: <strong>' . floor($outgoing) . '</strong><br>'
                        . 'Balance: <strong>' . floor($balance) . '</strong><br>'
                    )),            
            ];
        }else{
            $percentageView = auth()->user()->percentage_view / 100;

            $incoming = stk_request::where('paid', true)
                ->whereDate('created_at', today())
                ->where(function ($query) use ($user) {
                    $query->whereBetween('created_at', [
                        Carbon::today()->setTimeFromTimeString($user->start_time),
                        Carbon::today()->setTimeFromTimeString($user->end_time)
                    ])->orWhereBetween('created_at', [
                        Carbon::today()->setTimeFromTimeString($user->start_time2),
                        Carbon::today()->setTimeFromTimeString($user->end_time2)
                    ]);
                })
                ->sum('amount') * $percentageView;

            $outgoing = b2c_payments::where('status', true)
                ->whereDate('created_at', today())
                ->where(function ($query) use ($user) {
                    $query->whereBetween('created_at', [
                        Carbon::today()->setTimeFromTimeString($user->start_time),
                        Carbon::today()->setTimeFromTimeString($user->end_time)
                    ])->orWhereBetween('created_at', [
                        Carbon::today()->setTimeFromTimeString($user->start_time2),
                        Carbon::today()->setTimeFromTimeString($user->end_time2)
                    ]);
                })
                ->sum('amount');

            $players = player::whereDate('created_at','=',today())
                    ->where(function ($query) use ($user) {
                        $query->whereBetween('created_at', [
                            Carbon::today()->setTimeFromTimeString($user->start_time),
                            Carbon::today()->setTimeFromTimeString($user->end_time)
                        ])->orWhereBetween('created_at', [
                            Carbon::today()->setTimeFromTimeString($user->start_time2),
                            Carbon::today()->setTimeFromTimeString($user->end_time2)
                        ]);
                    })
                    ->count() * $percentageView;
            $plays = play::whereDate('created_at','=',today())
                ->where(function ($query) use ($user) {
                    $query->whereBetween('created_at', [
                        Carbon::today()->setTimeFromTimeString($user->start_time),
                        Carbon::today()->setTimeFromTimeString($user->end_time)
                    ])->orWhereBetween('created_at', [
                        Carbon::today()->setTimeFromTimeString($user->start_time2),
                        Carbon::today()->setTimeFromTimeString($user->end_time2)
                    ]);
                })
                    ->count() * $percentageView;

            $Sessions = PlayerSession::whereDate('created_at','=',today())
                            ->where(function ($query) use ($user) {
                                $query->whereBetween('created_at', [
                                    Carbon::today()->setTimeFromTimeString($user->start_time),
                                    Carbon::today()->setTimeFromTimeString($user->end_time)
                                ])->orWhereBetween('created_at', [
                                    Carbon::today()->setTimeFromTimeString($user->start_time2),
                                    Carbon::today()->setTimeFromTimeString($user->end_time2)
                                ]);
                            })
                            ->count();


            $balance = $incoming - $outgoing - $Sessions; // Compute balance
            return [
                Stat::make("Today's Stats", '')
                    ->description(new HtmlString(
                        'New Players: <strong>' . floor($players) . '</strong><br>'
                        . 'Sessions: <strong>' . $Sessions . '</strong><br>'
                        . 'Plays: <strong>' . floor($plays) . '</strong>'
                    )),   
                Stat::make("Payments", '')
                    ->description(new HtmlString(
                        'Incoming: <strong>' . floor($incoming) . '</strong><br>'
                        . 'Sessions: <strong>' . $Sessions . '</strong><br>'
                        . 'Winnings: <strong>' . floor($outgoing) . '</strong><br>'
                        . 'Balance: <strong>' . floor($balance) . '</strong><br>'
                    ))
            ];
        }
    }
}