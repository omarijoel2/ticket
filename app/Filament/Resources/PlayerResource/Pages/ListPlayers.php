<?php

namespace App\Filament\Resources\PlayerResource\Pages;

use App\Filament\Exports\PlayerExporter;
use App\Filament\Resources\PlayerResource;
use App\Models\player;
use Filament\Actions;
use Filament\Actions\ExportAction;
use Filament\Resources\Pages\ListRecords;

class ListPlayers extends ListRecords
{
    protected static string $resource = PlayerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Actions\CreateAction::make(),
            ExportAction::make()
                ->exporter(PlayerExporter::class)
        ];
    }
}
