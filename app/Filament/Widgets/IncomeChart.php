<?php

namespace App\Filament\Widgets;

use App\Models\stk_request;
use App\Models\b2c_payments;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Flowframe\Trend\Trend;
use Flowframe\Trend\TrendValue;
use Illuminate\Support\Carbon;

class IncomeChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int   $sort=1;
    
    protected static ?string $heading = 'Payments';

    protected function getData(): array
    {
        $user = auth()->user();
        if ($user->role === TRUE)
        {
            $data = Trend::query(stk_request::where('paid',true))
            ->between(
                start: now()->subDays(13)->startOfWeek(),
                end: now(),
            )
            ->perDay()
            ->sum('amount');

            $data2 = Trend::query(b2c_payments::where('status',true))
            ->between(
                start: now()->subDays(13)->startOfWeek(),
                end: now(),
            )
            ->perDay()
            ->sum('amount');
    
            return [
                'datasets' => [
                    [
                        'label' => 'Incoming Payments',
                        'data' => $data->map(fn (TrendValue $value) => $value->aggregate),
                        'borderColor' => 'lime'
                    ],
                    [
                        'label' => 'Outgoing Payments',
                        'data' => $data2->map(fn (TrendValue $value) => $value->aggregate),
                    ],
                ],
                'labels' => $data->map(fn (TrendValue $value) => $value->date),
            ];
        }
        else{
            $data = Trend::query(stk_request::where('paid',true)
            ->where(function ($query) use ($user) {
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
            ->sum('amount');

            $modifiedData = $data->map(function (TrendValue $value) {
                // Calculate the modified aggregate value based on the user's percentage view
                $modifiedAggregate = floor($value->aggregate * (auth()->user()->percentage_view / 100));
                
                // Update the aggregate property with the modified value
                $value->aggregate = $modifiedAggregate;
                
                return $value;
            });

            $data2 = Trend::query(b2c_payments::where('status',true)
            ->where(function ($query) use ($user) {
                $query->whereBetween('created_at', [
                    Carbon::today()->setTimeFromTimeString($user->start_time),
                    Carbon::today()->setTimeFromTimeString($user->end_time)
                ])->orWhereBetween('created_at', [
                    Carbon::today()->setTimeFromTimeString($user->start_time2),
                    Carbon::today()->setTimeFromTimeString($user->end_time2)
                ]);
            }))
            ->between(
                start: now()->startOfDay(),
                end: now(),
            )
            ->perHour()
            ->sum('amount');

            // $modifiedData2 = $data2->map(function (TrendValue $value) {
            //     // Calculate the modified aggregate value based on the user's percentage view
            //     $modifiedAggregate = floor($value->aggregate * (auth()->user()->percentage_view / 100));
                
            //     // Update the aggregate property with the modified value
            //     $value->aggregate = $modifiedAggregate;
                
            //     return $value;
            // });
    
            return [
                'datasets' => [
                    [
                        'label' => 'Incoming Payments',
                        'data' => $modifiedData->map(fn (TrendValue $value) => $value->aggregate),
                        'borderColor' => 'lime'
                    ],
                    [
                        'label' => 'Outgoing Payments',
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
