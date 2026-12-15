<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Filament\Support\Localized;
use App\Models\ShippingCity;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Only contact and delivery details are editable; amounts and statuses
 * change through the order workflow actions.
 */
class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make(__('admin.orders.sections.customer'))
                    ->icon(Heroicon::OutlinedUser)
                    ->schema([
                        TextInput::make('customer_name')
                            ->label(__('admin.orders.fields.customer_name'))
                            ->required()
                            ->maxLength(150),
                        TextInput::make('phone')
                            ->label(__('admin.orders.fields.phone'))
                            ->tel()
                            ->required()
                            ->maxLength(30),
                        TextInput::make('email')
                            ->label(__('admin.orders.fields.email'))
                            ->email()
                            ->maxLength(150),
                    ]),
                Section::make(__('admin.orders.sections.shipping'))
                    ->icon(Heroicon::OutlinedTruck)
                    ->schema([
                        Select::make('city_id')
                            ->label(__('admin.orders.fields.city'))
                            ->relationship('city', 'name_ar')
                            ->getOptionLabelFromRecordUsing(fn (ShippingCity $city): string => Localized::pick($city->name_ar, $city->name_en))
                            ->searchable()
                            ->preload(),
                        Textarea::make('address')
                            ->label(__('admin.orders.fields.address'))
                            ->required()
                            ->rows(2)
                            ->maxLength(500),
                        TextInput::make('tracking_number')
                            ->label(__('admin.orders.fields.tracking_number'))
                            ->maxLength(100),
                    ]),
                Textarea::make('notes')
                    ->label(__('admin.orders.fields.notes'))
                    ->rows(3)
                    ->maxLength(1000)
                    ->columnSpanFull(),
            ]);
    }
}
