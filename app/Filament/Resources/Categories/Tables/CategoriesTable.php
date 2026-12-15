<?php

namespace App\Filament\Resources\Categories\Tables;

use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Support\Localized;
use App\Models\Banner;
use App\Models\Category;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('parent')->withCount('products'))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('image')
                    ->label('')
                    ->state(fn (Category $record): ?string => $record->image ? url(Banner::resolveUrl($record->image)) : null)
                    ->defaultImageUrl(asset('images/admin/product-placeholder.svg'))
                    ->imageSize(48)
                    ->extraImgAttributes(['class' => 'qs-product-thumb']),
                TextColumn::make('name_ar')
                    ->label(__('admin.catalog.fields.name_ar'))
                    ->state(fn (Category $record): string => Localized::pick($record->name_ar, $record->name_en))
                    ->description(fn (Category $record): string => collect([
                        $record->parent ? Localized::pick($record->parent->name_ar, $record->parent->name_en) : null,
                        '/'.$record->slug,
                    ])->filter()->implode(' · '))
                    ->weight(FontWeight::SemiBold)
                    ->searchable(['name_ar', 'name_en', 'slug']),
                TextColumn::make('products_count')
                    ->label(__('admin.catalog.fields.products_count'))
                    ->badge()
                    ->color('gray')
                    ->alignCenter()
                    ->sortable(),
                ToggleColumn::make('show_in_menu')
                    ->disabled(fn (): bool => ! CategoryResource::userCan('update'))
                    ->label(__('admin.catalog.fields.show_in_menu')),
                ToggleColumn::make('is_active')
                    ->disabled(fn (): bool => ! CategoryResource::userCan('update'))
                    ->label(__('admin.catalog.fields.is_active')),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
