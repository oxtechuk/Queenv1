<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Filament\Support\Localized;
use App\Models\Address;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class AddressesRelationManager extends RelationManager
{
    protected static string $relationship = 'addresses';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.customers.sections.addresses');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('address')
            ->modifyQueryUsing(fn ($query) => $query->with('city'))
            ->columns([
                TextColumn::make('city.name_ar')
                    ->label(__('admin.customers.fields.city'))
                    ->state(fn (Address $record): string => Localized::pick($record->city?->name_ar, $record->city?->name_en))
                    ->icon(Heroicon::OutlinedMapPin),
                TextColumn::make('address')
                    ->label(__('admin.customers.fields.address'))
                    ->wrap(),
                IconColumn::make('is_default')
                    ->label(__('admin.customers.fields.is_default'))
                    ->boolean(),
            ]);
    }
}
