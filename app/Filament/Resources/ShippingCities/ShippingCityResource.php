<?php

namespace App\Filament\Resources\ShippingCities;

use App\Filament\Concerns\ChecksPanelPermissions;
use App\Filament\Navigation\AdminNavigationGroup;
use App\Filament\Resources\ShippingCities\Pages\CreateShippingCity;
use App\Filament\Resources\ShippingCities\Pages\EditShippingCity;
use App\Filament\Resources\ShippingCities\Pages\ListShippingCities;
use App\Filament\Resources\ShippingCities\Schemas\ShippingCityForm;
use App\Filament\Resources\ShippingCities\Tables\ShippingCitiesTable;
use App\Models\ShippingCity;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ShippingCityResource extends Resource
{
    use ChecksPanelPermissions;

    public static function permissionArea(): string
    {
        return 'shipping_cities';
    }

    protected static ?string $model = ShippingCity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Settings;

    protected static ?int $navigationSort = 20;

    public static function getModelLabel(): string
    {
        return __('admin.resources.shipping_cities.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.shipping_cities.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return ShippingCityForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ShippingCitiesTable::configure($table);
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
            'index' => ListShippingCities::route('/'),
            'create' => CreateShippingCity::route('/create'),
            'edit' => EditShippingCity::route('/{record}/edit'),
        ];
    }
}
