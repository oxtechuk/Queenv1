<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Support\Localized;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Services\ProductVariantGenerator;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Unique;

/**
 * @method Product getOwnerRecord()
 */
class VariantsRelationManager extends RelationManager
{
    protected static string $relationship = 'variants';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.products.tabs.inventory');
    }

    public function isReadOnly(): bool
    {
        return ! ProductResource::userCan('update');
    }

    /**
     * @return array<int, string>
     */
    protected static function colorOptions(): array
    {
        return Color::query()->orderBy('sort_order')->get()
            ->mapWithKeys(fn (Color $color): array => [$color->id => Localized::pick($color->name_ar, $color->name_en)])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    protected static function sizeOptions(): array
    {
        return Size::query()->orderBy('sort_order')->pluck('label', 'id')->all();
    }

    public function form(Schema $schema): Schema
    {
        $currency = __('admin.common.currency');

        return $schema
            ->components([
                Select::make('color_id')
                    ->label(__('admin.products.fields.color'))
                    ->options(static::colorOptions())
                    ->native(false)
                    ->required()
                    ->unique(
                        table: ProductVariant::class,
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule
                            ->where('product_id', $this->getOwnerRecord()->getKey())
                            ->where('size_id', $get('size_id')),
                    ),
                Select::make('size_id')
                    ->label(__('admin.products.fields.size'))
                    ->options(static::sizeOptions())
                    ->native(false)
                    ->required(),
                TextInput::make('sku')
                    ->label(__('admin.products.fields.sku'))
                    ->required()
                    ->maxLength(191)
                    ->unique(table: ProductVariant::class, ignoreRecord: true),
                TextInput::make('stock')
                    ->label(__('admin.products.fields.stock'))
                    ->required()
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->default(0),
                TextInput::make('price_override')
                    ->label(__('admin.products.fields.price_override'))
                    ->numeric()
                    ->minValue(0)
                    ->suffix($currency),
            ]);
    }

    public function table(Table $table): Table
    {
        $currency = __('admin.common.currency');

        return $table
            ->recordTitleAttribute('sku')
            ->modifyQueryUsing(fn ($query) => $query->with(['color', 'size']))
            ->defaultSort('color_id')
            ->columns([
                ColorColumn::make('color.hex')
                    ->label('')
                    ->grow(false),
                TextColumn::make('color.name_ar')
                    ->label(__('admin.products.fields.color'))
                    ->state(fn (ProductVariant $record): string => Localized::pick($record->color?->name_ar, $record->color?->name_en))
                    ->sortable(),
                TextColumn::make('size.label')
                    ->label(__('admin.products.fields.size'))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('sku')
                    ->label(__('admin.products.fields.sku'))
                    ->fontFamily('mono')
                    ->copyable()
                    ->searchable(),
                TextInputColumn::make('stock')
                    ->disabled(fn (): bool => ! ProductResource::userCan('update'))
                    ->label(__('admin.products.fields.stock'))
                    ->type('number')
                    ->rules(['required', 'integer', 'min:0'])
                    ->sortable(),
                TextColumn::make('price_override')
                    ->label(__('admin.products.fields.price_override'))
                    ->formatStateUsing(fn (?float $state): ?string => $state === null ? null : number_format($state, 2).' '.$currency)
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('color_id')
                    ->label(__('admin.products.fields.color'))
                    ->options(static::colorOptions()),
                SelectFilter::make('size_id')
                    ->label(__('admin.products.fields.size'))
                    ->options(static::sizeOptions()),
            ])
            ->headerActions([
                $this->generateAction(),
                CreateAction::make()->icon(Heroicon::OutlinedPlus)->color('gray'),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    $this->setStockBulkAction(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    protected function generateAction(): Action
    {
        return Action::make('generateVariants')
            ->label(__('admin.products.actions.generate_variants'))
            ->icon(Heroicon::OutlinedSparkles)
            ->visible(fn (): bool => ! $this->isReadOnly())
            ->modalDescription(__('admin.products.hints.variants_create'))
            ->modalWidth('3xl')
            ->schema([
                CheckboxList::make('colors')
                    ->label(__('admin.products.fields.colors'))
                    ->options(static::colorOptions())
                    ->columns(['default' => 2, 'md' => 4])
                    ->bulkToggleable()
                    ->required(),
                CheckboxList::make('sizes')
                    ->label(__('admin.products.fields.sizes'))
                    ->options(static::sizeOptions())
                    ->columns(['default' => 3, 'md' => 6])
                    ->bulkToggleable()
                    ->required(),
                Grid::make(2)->schema([
                    TextInput::make('stock')
                        ->label(__('admin.products.fields.initial_stock'))
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->default(0)
                        ->required(),
                    TextInput::make('price_override')
                        ->label(__('admin.products.fields.price_override'))
                        ->numeric()
                        ->minValue(0)
                        ->suffix(__('admin.common.currency')),
                ]),
            ])
            ->action(function (array $data, ProductVariantGenerator $generator): void {
                $created = $generator->generate(
                    $this->getOwnerRecord(),
                    array_map('intval', $data['colors']),
                    array_map('intval', $data['sizes']),
                    (int) $data['stock'],
                    filled($data['price_override'] ?? null) ? (float) $data['price_override'] : null,
                );

                Notification::make()
                    ->title(__('admin.products.actions.variants_generated', ['count' => $created]))
                    ->success()
                    ->send();
            });
    }

    protected function setStockBulkAction(): BulkAction
    {
        return BulkAction::make('setStock')
            ->authorize(fn (): bool => ProductResource::userCan('update'))
            ->label(__('admin.products.actions.set_stock'))
            ->icon(Heroicon::OutlinedArchiveBox)
            ->schema([
                TextInput::make('stock')
                    ->label(__('admin.products.fields.stock'))
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->required(),
            ])
            ->action(function (Collection $records, array $data): void {
                ProductVariant::query()->whereKey($records->modelKeys())->update(['stock' => (int) $data['stock']]);

                Notification::make()
                    ->title(__('admin.products.actions.stock_updated'))
                    ->success()
                    ->send();
            })
            ->deselectRecordsAfterCompletion();
    }
}
