<?php

namespace App\Filament\Resources\ShippingCities\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ShippingCityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name_ar')
                    ->required(),
                TextInput::make('country')
                    ->required()
                    ->default('AE'),
                TextInput::make('rate')
                    ->required()
                    ->numeric()
                    ->default(20.0),
                TextInput::make('free_over')
                    ->numeric()
                    ->default(0.0),
                TextInput::make('eta_days'),
                Toggle::make('is_active')
                    ->default(true)
                    ->required(),
            ]);
    }
}
