<?php

namespace App\Filament\Resources\Reviews\Schemas;

use App\Filament\Support\Localized;
use App\Models\Product;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ReviewForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make()
                    ->columnSpan(['default' => 3, 'lg' => 2])
                    ->columns(2)
                    ->schema([
                        Select::make('product_id')
                            ->label(__('admin.reviews.fields.product'))
                            ->relationship('product', 'name_ar')
                            ->getOptionLabelFromRecordUsing(fn (Product $product): string => Localized::pick($product->name_ar, $product->name_en).' · '.$product->code)
                            ->searchable(['name_ar', 'name_en', 'code'])
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('name')
                            ->label(__('admin.reviews.fields.name'))
                            ->required()
                            ->maxLength(100),
                        TextInput::make('city')
                            ->label(__('admin.reviews.fields.city'))
                            ->maxLength(100),
                        ToggleButtons::make('rating')
                            ->label(__('admin.reviews.fields.rating'))
                            ->options([1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5'])
                            ->icons(array_fill_keys([1, 2, 3, 4, 5], Heroicon::Star))
                            ->colors(array_fill_keys([1, 2, 3, 4, 5], 'gold'))
                            ->inline()
                            ->default(5)
                            ->required()
                            ->columnSpanFull(),
                        Textarea::make('body')
                            ->label(__('admin.reviews.fields.body'))
                            ->required()
                            ->rows(4)
                            ->maxLength(2000)
                            ->columnSpanFull(),
                    ]),
                Section::make()
                    ->columnSpan(['default' => 3, 'lg' => 1])
                    ->schema([
                        Toggle::make('is_approved')
                            ->label(__('admin.reviews.fields.is_approved')),
                        Textarea::make('reply')
                            ->label(__('admin.reviews.fields.reply'))
                            ->rows(5)
                            ->maxLength(2000),
                    ]),
            ]);
    }
}
