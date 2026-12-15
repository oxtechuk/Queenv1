<?php

namespace App\Filament\Resources\Settings\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SettingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('key')
                    ->required()
                    ->disabledOn('edit'),
                Textarea::make('value')
                    ->rows(12)
                    ->columnSpanFull()
                    ->formatStateUsing(fn ($state) => is_array($state)
                        ? json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
                        : $state)
                    ->dehydrateStateUsing(fn ($state) => is_string($state)
                        ? (json_decode($state, true) ?? [])
                        : $state),
            ]);
    }
}
