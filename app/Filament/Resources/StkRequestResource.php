<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StkRequestResource\Pages;
use App\Filament\Resources\StkRequestResource\RelationManagers;
use App\Models\stk_request;
use Filament\Forms;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class StkRequestResource extends Resource
{
    protected static ?string $model = stk_request::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-down-on-square-stack';
    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return auth()->user()->role;
    }
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                //
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('phone_number')->searchable(),
                TextColumn::make('amount'),
                TextColumn::make('mpesa_receipt_number'),
                TextColumn::make('response_description'),
                TextColumn::make('result_description'),
                TextColumn::make('paid')
                    ->getStateUsing( function (Model $record){
                        if ($record->paid == 0 || $record->paid == null){
                            return  'Pending';
                        }
                        else{
                            return  'Paid';
                        }
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Pending' => 'warning',
                        'Paid' => 'success'
                    })
                // TextColumn::make('created_at'),

            ])
            ->filters([
                //
            ])
            ->actions([
                // Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    // Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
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
            'index' => Pages\ListStkRequests::route('/'),
            // 'create' => Pages\CreateStkRequest::route('/create'),
            // 'edit' => Pages\EditStkRequest::route('/{record}/edit'),
        ];
    }
}
