<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Filament\Resources\Orders\OrderLabels;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Support\Localized;
use App\Models\Product;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class WishlistRelationManager extends RelationManager
{
    protected static string $relationship = 'wishlistProducts';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.customers.sections.wishlist');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name_ar')
            ->modifyQueryUsing(fn ($query) => $query->with('primaryImage'))
            ->columns([
                ImageColumn::make('thumbnail')
                    ->label('')
                    ->state(fn (Product $record): ?string => $record->primaryImage ? url($record->primaryImage->url) : null)
                    ->defaultImageUrl(asset('images/admin/product-placeholder.svg'))
                    ->imageSize(48)
                    ->extraImgAttributes(['class' => 'qs-product-thumb']),
                TextColumn::make('name_ar')
                    ->label(__('admin.customers.fields.product'))
                    ->state(fn (Product $record): string => Localized::pick($record->name_ar, $record->name_en))
                    ->description(fn (Product $record): string => $record->code),
                TextColumn::make('price')
                    ->label(__('admin.customers.fields.price'))
                    ->formatStateUsing(fn (float $state): string => OrderLabels::money($state)),
            ])
            ->recordUrl(fn (Product $record): string => ProductResource::getUrl('edit', ['record' => $record]));
    }
}
