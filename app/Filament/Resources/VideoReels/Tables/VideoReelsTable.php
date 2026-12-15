<?php

namespace App\Filament\Resources\VideoReels\Tables;

use App\Filament\Resources\VideoReels\VideoReelResource;
use App\Filament\Support\Localized;
use App\Models\VideoReel;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class VideoReelsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('poster_image')
                    ->label(__('admin.reels.fields.poster_image'))
                    ->state(fn (VideoReel $record): ?string => $record->resolvedPosterUrl())
                    ->defaultImageUrl(asset('images/admin/product-placeholder.svg'))
                    ->imageHeight('4.5rem')
                    ->imageWidth('3rem')
                    ->extraImgAttributes(['class' => 'qs-product-thumb']),
                TextColumn::make('title_ar')
                    ->label(__('admin.reels.fields.title_ar'))
                    ->state(fn (VideoReel $record): string => Localized::pick($record->title_ar, $record->title_en) ?: ($record->product?->name_ar ?? "#{$record->id}"))
                    ->description(fn (VideoReel $record): ?string => $record->video_url ?: $record->video_file)
                    ->weight(FontWeight::SemiBold)
                    ->limit(50)
                    ->wrap(),
                TextColumn::make('source')
                    ->label(__('admin.reels.fields.source'))
                    ->state(fn (VideoReel $record): string => $record->resolvedSource()['sourceType'])
                    ->formatStateUsing(fn (string $state): string => __("admin.reels.sources.{$state}"))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'youtube' => 'danger',
                        'instagram' => 'warning',
                        default => 'info',
                    }),
                TextColumn::make('product.name_ar')
                    ->label(__('admin.reels.fields.product_id'))
                    ->placeholder('—')
                    ->searchable(),
                ToggleColumn::make('is_active')
                    ->disabled(fn (): bool => ! VideoReelResource::userCan('update'))
                    ->label(__('admin.reels.fields.is_active')),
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
