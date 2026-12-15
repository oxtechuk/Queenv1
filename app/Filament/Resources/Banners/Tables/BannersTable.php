<?php

namespace App\Filament\Resources\Banners\Tables;

use App\Filament\Resources\Banners\BannerResource;
use App\Filament\Support\Localized;
use App\Models\Banner;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class BannersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('image')
                    ->label(__('admin.banners.fields.image'))
                    ->state(fn (Banner $record): ?string => $record->image ? url(Banner::resolveUrl($record->image)) : null)
                    ->defaultImageUrl(asset('images/admin/product-placeholder.svg'))
                    ->imageHeight('4.5rem')
                    ->imageWidth('10rem')
                    ->extraImgAttributes(['class' => 'qs-product-thumb']),
                TextColumn::make('title_ar')
                    ->label(__('admin.banners.fields.title'))
                    ->state(fn (Banner $record): string => Localized::pick($record->title_ar, $record->title_en) ?: ($record->alt ?? ($record->video ? 'فيديو' : '—')))
                    ->description(fn (Banner $record): ?string => collect([
                        $record->video ? '🎬 فيديو' : null,
                        $record->link,
                    ])->filter()->implode(' · ') ?: null)
                    ->weight(FontWeight::SemiBold)
                    ->wrap(),
                TextColumn::make('state')
                    ->label(__('admin.banners.fields.state'))
                    ->state(fn (Banner $record): string => $record->visibilityState())
                    ->formatStateUsing(fn (string $state): string => __("admin.banners.states.{$state}"))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'live' => 'success',
                        'scheduled' => 'info',
                        'expired' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('starts_at')
                    ->label(__('admin.banners.fields.starts_at'))
                    ->dateTime('Y-m-d H:i')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('ends_at')
                    ->label(__('admin.banners.fields.ends_at'))
                    ->dateTime('Y-m-d H:i')
                    ->placeholder('—')
                    ->toggleable(),
                ToggleColumn::make('is_active')
                    ->disabled(fn (): bool => ! BannerResource::userCan('update'))
                    ->label(__('admin.banners.fields.is_active')),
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
