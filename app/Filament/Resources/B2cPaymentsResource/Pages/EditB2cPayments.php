<?php

namespace App\Filament\Resources\B2cPaymentsResource\Pages;

use App\Filament\Resources\B2cPaymentsResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditB2cPayments extends EditRecord
{
    protected static string $resource = B2cPaymentsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
