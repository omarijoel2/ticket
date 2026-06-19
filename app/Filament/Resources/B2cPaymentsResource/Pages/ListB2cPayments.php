<?php

namespace App\Filament\Resources\B2cPaymentsResource\Pages;

use App\Filament\Resources\B2cPaymentsResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListB2cPayments extends ListRecords
{
    protected static string $resource = B2cPaymentsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Actions\CreateAction::make(),
        ];
    }
}
