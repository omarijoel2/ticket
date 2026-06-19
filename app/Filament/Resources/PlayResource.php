<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PlayResource\Pages;
use App\Filament\Resources\PlayResource\RelationManagers;
use App\Models\play;
use Filament\Forms;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\QueryBuilder;
use Filament\Tables\Filters\QueryBuilder\Constraints\DateConstraint;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PlayResource extends Resource
{
    protected static ?string $model = play::class;

    protected static ?string $navigationIcon = 'heroicon-o-puzzle-piece';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('box')->required(),
                TextInput::make('number')->required(),
                TextInput::make('result')->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        // Fetch options from the database
        $options = play::pluck('origin', 'origin')->toArray();

        return $table
            ->columns([
                TextColumn::make('box')->label('Ticket'),
                TextColumn::make('number')->searchable(),
                TextColumn::make('origin')->color('amber'), 
                TextColumn::make('result')
                    ->getStateUsing( function (Model $record){
                        if ($record->result){
                            return  'Win';
                        }
                        else{
                            return  'Lose';
                        }
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Lose' => 'danger',
                        'Win' => 'success'
                    }),
                TextColumn::make('created_at'),

            ])
            ->filters([
                SelectFilter::make('result')
                    ->options([
                        '0' => 'Lose',
                        '1' => 'Win'
                    ]),
                SelectFilter::make('origin')
                    ->options($options),
                QueryBuilder::make()
                    ->constraints([
                    DateConstraint::make('created_at')
                    ])
            ])
            ->actions([
                // Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                // Tables\Actions\BulkActionGroup::make([
                //     Tables\Actions\DeleteBulkAction::make(),
                // ]),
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
            'index' => Pages\ListPlays::route('/'),
            // 'create' => Pages\CreatePlay::route('/create'),
            // 'edit' => Pages\EditPlay::route('/{record}/edit'),
        ];
    }
}
