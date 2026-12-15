<?php

namespace App\Filament\Resources\Coupons\Pages;

use App\Filament\Resources\Coupons\CouponResource;
use App\Filament\Resources\Coupons\Schemas\CouponForm;
use App\Filament\Support\DiscountLabels;
use App\Models\Coupon;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

class ListCoupons extends ListRecords
{
    protected static string $resource = CouponResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->generateBatchAction(),
            CreateAction::make()->icon(Heroicon::OutlinedPlus),
        ];
    }

    /**
     * Creates many single-use coupons at once, e.g. for influencers or gift cards.
     */
    protected function generateBatchAction(): Action
    {
        return Action::make('generateBatch')
            ->authorize(fn (): bool => CouponResource::userCan('create'))
            ->label(__('admin.discounts.actions.generate_batch'))
            ->icon(Heroicon::OutlinedSquaresPlus)
            ->color('gray')
            ->modalWidth('2xl')
            ->schema([
                Grid::make(2)->schema([
                    TextInput::make('prefix')
                        ->label(__('admin.discounts.fields.prefix'))
                        ->default('QS')
                        ->alphaNum()
                        ->maxLength(10),
                    TextInput::make('quantity')
                        ->label(__('admin.discounts.fields.quantity'))
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->maxValue(500)
                        ->default(10)
                        ->required(),
                ]),
                ToggleButtons::make('type')
                    ->label(__('admin.discounts.fields.type'))
                    ->options(DiscountLabels::types(['percent', 'fixed', 'free_shipping']))
                    ->default('percent')
                    ->inline()
                    ->live()
                    ->required(),
                Grid::make(2)->schema([
                    TextInput::make('value')
                        ->label(__('admin.discounts.fields.value'))
                        ->numeric()
                        ->minValue(0.01)
                        ->maxValue(fn (Get $get): ?int => $get('type') === 'percent' ? 100 : null)
                        ->required(fn (Get $get): bool => $get('type') !== 'free_shipping')
                        ->visible(fn (Get $get): bool => $get('type') !== 'free_shipping'),
                    TextInput::make('per_customer_limit')
                        ->label(__('admin.discounts.fields.max_uses'))
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->default(1),
                    DateTimePicker::make('ends_at')
                        ->label(__('admin.discounts.fields.ends_at'))
                        ->native(false)
                        ->seconds(false),
                ]),
            ])
            ->action(function (array $data): void {
                $quantity = (int) $data['quantity'];
                $usesPerCode = filled($data['per_customer_limit'] ?? null) ? (int) $data['per_customer_limit'] : null;

                DB::transaction(function () use ($data, $quantity, $usesPerCode): void {
                    for ($index = 0; $index < $quantity; $index++) {
                        Coupon::query()->create([
                            'code' => CouponForm::randomCode($data['prefix'] ?: 'QS'),
                            'type' => $data['type'],
                            'value' => (float) ($data['value'] ?? 0),
                            'max_uses' => $usesPerCode,
                            'per_customer_limit' => $usesPerCode,
                            'applies_to' => 'all',
                            'ends_at' => $data['ends_at'] ?? null,
                            'is_active' => true,
                        ]);
                    }
                });

                Notification::make()
                    ->title(__('admin.discounts.actions.batch_created', ['count' => $quantity]))
                    ->success()
                    ->send();
            });
    }
}
