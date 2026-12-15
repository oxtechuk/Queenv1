<?php

namespace App\Filament\Resources\Promotions\Tables;

use App\Filament\Resources\Promotions\PromotionResource;
use App\Filament\Resources\Promotions\Schemas\PromotionForm;
use App\Filament\Support\DiscountLabels;
use App\Filament\Support\Localized;
use App\Models\Promotion;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PromotionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('priority', 'desc')
            ->columns([
                TextColumn::make('name_ar')
                    ->label(__('admin.discounts.fields.name'))
                    ->state(fn (Promotion $record): string => Localized::pick($record->name_ar, $record->name_en))
                    ->description(fn (Promotion $record): ?string => Localized::pick($record->badge_ar, $record->badge_en) ?: null)
                    ->weight(FontWeight::SemiBold)
                    ->searchable(['name_ar', 'name_en']),
                TextColumn::make('type')
                    ->label(__('admin.discounts.fields.value'))
                    ->formatStateUsing(fn (Promotion $record): string => DiscountLabels::summary($record->type, $record->value, $record->buy_quantity, $record->get_quantity))
                    ->description(fn (Promotion $record): string => __("admin.discounts.scopes.{$record->applies_to}"))
                    ->badge()
                    ->color('gold'),
                TextColumn::make('state')
                    ->label(__('admin.discounts.fields.state'))
                    ->state(fn (Promotion $record): string => $record->state())
                    ->formatStateUsing(fn (string $state): string => DiscountLabels::state($state))
                    ->badge()
                    ->color(fn (string $state): string => DiscountLabels::stateColor($state)),
                TextColumn::make('priority')
                    ->label(__('admin.discounts.fields.priority'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),
                IconColumn::make('is_flash_sale')
                    ->label(__('admin.discounts.fields.is_flash_sale'))
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedBolt)
                    ->trueColor('gold')
                    ->falseIcon(Heroicon::OutlinedMinus),
                TextColumn::make('ends_at')
                    ->label(__('admin.discounts.fields.ends_at'))
                    ->dateTime('Y-m-d H:i')
                    ->placeholder('—')
                    ->sortable(),
                ToggleColumn::make('is_active')
                    ->disabled(fn (): bool => ! PromotionResource::userCan('update'))
                    ->label(__('admin.discounts.fields.is_active')),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label(__('admin.discounts.fields.type'))
                    ->options(DiscountLabels::types(PromotionForm::TYPES)),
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
