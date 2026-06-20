<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReminderSettingResource\Pages;
use App\Models\ReminderSetting;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ReminderSettingResource extends Resource
{
    protected static ?string $model = ReminderSetting::class;

    protected static ?string $navigationIcon = 'heroicon-o-bell-alert';

    protected static ?string $navigationLabel = 'SMS Reminders';

    protected static ?string $modelLabel = 'SMS Reminder';

    protected static ?int $navigationSort = 7;

    public static function canAccess(): bool
    {
        return auth()->user()->role;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Toggle::make('is_active')
                    ->label('Reminders active')
                    ->helperText('Turn the daily play-reminder SMS on or off for all players.')
                    ->default(true),
                Textarea::make('message')
                    ->label('Reminder message')
                    ->required()
                    ->rows(5)
                    ->maxLength(459)
                    ->helperText('Sent once a day to each player at the same time of day they first played.'),
                Placeholder::make('placeholders')
                    ->label('Available placeholders')
                    ->content('{number} = player phone number  •  {first_time} = the time they first played (e.g. 7:45 PM)  •  {date} = today\'s date'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                IconColumn::make('is_active')->boolean()->label('Active'),
                TextColumn::make('message')->limit(70)->wrap(),
                TextColumn::make('updated_at')->dateTime()->label('Last updated'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReminderSettings::route('/'),
            'edit' => Pages\EditReminderSetting::route('/{record}/edit'),
        ];
    }
}
