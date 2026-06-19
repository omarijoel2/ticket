<?php

namespace App\Filament\Resources\StkRequestResource\Pages;

use App\Filament\Resources\StkRequestResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListStkRequests extends ListRecords
{
    protected static string $resource = StkRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Actions\CreateAction::make(),
        ];
    }
}
