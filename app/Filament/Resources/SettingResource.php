<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SettingResource\Pages;
use App\Filament\Resources\SettingResource\RelationManagers;
use App\Models\setting;
use Filament\Forms;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Cache;

class SettingResource extends Resource 
{
    protected static ?string $model = setting::class;

    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static ?int $navigationSort = 6;

    public static function canAccess(): bool
    {
        return auth()->user()->role;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('box')->required(),
                TextInput::make('min_bet')->numeric()->required()->lt('max_bet'),
                TextInput::make('max_bet')->numeric()->required()->gt('min_bet'),
                TextInput::make('out_of')->required()->gte('winners_out_of')
                    ->afterStateUpdated(function ($component, $state) {
                        // Your cache clearing logic here
                        Cache::forget('predicted_winners');
                    }),
                TextInput::make('winners_out_of')->required()->lte('out_of')
                    ->afterStateUpdated(function ($component, $state) {
                        // Your cache clearing logic here
                        Cache::forget('predicted_winners');
                        Cache::forget('reference_point');
                    }),
                TextInput::make('min_winings')->required(),
                TextInput::make('max_winings')->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('box')->label('Ticket'),
                TextColumn::make('min_bet'),
                TextColumn::make('max_bet'),
                TextColumn::make('out_of'),
                TextColumn::make('winners_out_of'),
                TextColumn::make('min_winings'),
                TextColumn::make('max_winings'),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSettings::route('/'),
            'create' => Pages\CreateSetting::route('/create'),
            'edit' => Pages\EditSetting::route('/{record}/edit'),
        ];
    }
}
