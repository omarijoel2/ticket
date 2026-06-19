<?php

namespace App\Filament\Widgets;

use App\Models\play;
use App\Models\PlayerSession;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Flowframe\Trend\Trend;
use Flowframe\Trend\TrendValue;
use Illuminate\Support\Carbon;

class PlaysChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int   $sort=1;

    protected static ?string $heading = 'Plays';

    protected function getData(): array
    {
        $user = auth()->user();

        if (auth()->user()->role === TRUE)
        {
            $data = Trend::model(play::class)
            ->between(
                start: now()->subDays(13)->startOfWeek(),
                end: now(),
            )
            ->perDay()
            ->count();

            $data2 = Trend::model(PlayerSession::class)
            ->between(
                start: now()->subDays(13)->startOfWeek(),
                end: now(),
            )
            ->perDay()
            ->count();

            return [
                'datasets' => [
                    [
                        'label' => 'Plays',
                        'data' => $data->map(fn (TrendValue $value) => $value->aggregate),
                        'borderColor' => 'lime'
                    ],
                    [
                        'label' => 'Sessions',
                        'data' => $data2->map(fn (TrendValue $value) => $value->aggregate),
                    ],

                ],
                'labels' => $data->map(fn (TrendValue $value) => $value->date),
            ];
        }
        else{
            $data = Trend::query(play::where(function ($query) use ($user) {
                $query->whereBetween('created_at', [
                    Carbon::today()->setTimeFromTimeString($user->start_time),
                    Carbon::today()->setTimeFromTimeString($user->end_time)
                ])->orWhereBetween('created_at', [
                    Carbon::today()->setTimeFromTimeString($user->start_time2),
                    Carbon::today()->setTimeFromTimeString($user->end_time2)
                ]);
            })
            )
            ->between(
                start: now()->startOfDay(),
                end: now(),
            )
            ->perHour()
            ->count();

            $data2 = Trend::query(PlayerSession::where(function ($query) use ($user) {
                $query->whereBetween('created_at', [
                    Carbon::today()->setTimeFromTimeString($user->start_time),
                    Carbon::today()->setTimeFromTimeString($user->end_time)
                ])->orWhereBetween('created_at', [
                    Carbon::today()->setTimeFromTimeString($user->start_time2),
                    Carbon::today()->setTimeFromTimeString($user->end_time2)
                ]);
            })
            )
            
            ->between(
                start: now()->subDays(13)->startOfWeek(),
                end: now(),
            )
            ->perHour()
            ->count();
    
            $modifiedData = $data->map(function (TrendValue $value) {
                // Calculate the modified aggregate value based on the user's percentage view
                $modifiedAggregate = floor($value->aggregate * (auth()->user()->percentage_view / 100));
                
                // Update the aggregate property with the modified value
                $value->aggregate = $modifiedAggregate;
                
                return $value;
            });
            
            return [
                'datasets' => [
                    [
                        'label' => 'Plays',
                        'data' => $modifiedData->map(fn (TrendValue $value) => $value->aggregate),
                        'borderColor' => 'lime'
                    ],
                    [
                        'label' => 'Sessions',
                        'data' => $data2->map(fn (TrendValue $value) => $value->aggregate),
                    ],
                ],
                'labels' => $data->map(fn (TrendValue $value) => Carbon::parse($value->date)->format('H:i')),
            ];
        }

    }

    protected function getType(): string
    {
        return 'line';
    }
}
