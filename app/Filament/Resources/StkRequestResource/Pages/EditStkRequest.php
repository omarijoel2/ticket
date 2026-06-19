<?php

namespace App\Filament\Resources\StkRequestResource\Pages;

use App\Filament\Resources\StkRequestResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditStkRequest extends EditRecord
{
    protected static string $resource = StkRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
