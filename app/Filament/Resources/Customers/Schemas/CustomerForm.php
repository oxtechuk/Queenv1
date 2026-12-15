<?php

namespace App\Filament\Resources\Customers\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('admin.customers.sections.profile'))
                    ->icon(Heroicon::OutlinedUser)
                    ->columns(3)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('admin.customers.fields.name'))
                            ->required()
                            ->maxLength(150),
                        TextInput::make('phone')
                            ->label(__('admin.customers.fields.phone'))
                            ->tel()
                            ->maxLength(30)
                            ->unique(ignoreRecord: true),
                        TextInput::make('email')
                            ->label(__('admin.customers.fields.email'))
                            ->email()
                            ->maxLength(150)
                            ->unique(ignoreRecord: true),
                    ]),
            ]);
    }
}
