<?php

namespace App\Filament\Resources\ShippingCities\Pages;

use App\Filament\Resources\ShippingCities\ShippingCityResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShippingCities extends ListRecords
{
    protected static string $resource = ShippingCityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
