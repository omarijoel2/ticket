<?php

namespace App\Filament\Resources;

use App\Filament\Resources\B2cPaymentsResource\Pages;
use App\Filament\Resources\B2cPaymentsResource\RelationManagers;
use App\Models\b2c_payments;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class B2cPaymentsResource extends Resource
{
    protected static ?string $model = b2c_payments::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-up-on-square-stack';

    protected static ?int $navigationSort = 4;
    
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
                TextColumn::make('msisdn')->searchable(),
                TextColumn::make('amount'),
                TextColumn::make('status')
                ->getStateUsing( function (Model $record){
                    if ($record->status == 1 ){
                        return  'Paid';
                    }
                    else{
                        return  'Pending';
                    }
                })
                ->color(fn (string $state): string => match ($state) {
                    'Pending' => 'warning',
                    'Paid' => 'success'
                }),
                TextColumn::make('receiver_party_public_name')->searchable(),
                TextColumn::make('transaction_id'),
                TextColumn::make('response_description'),
                TextColumn::make('created_at'),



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
            ->defaultSort('created_at', 'desc');;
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
            'index' => Pages\ListB2cPayments::route('/'),
            // 'create' => Pages\CreateB2cPayments::route('/create'),
            // 'edit' => Pages\EditB2cPayments::route('/{record}/edit'),
        ];
    }
}
