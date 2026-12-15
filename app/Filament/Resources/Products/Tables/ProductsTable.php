<?php

namespace App\Filament\Resources\Products\Tables;

use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Products\Schemas\ProductForm;
use App\Filament\Support\Localized;
use App\Models\Category;
use App\Models\Fabric;
use App\Models\Product;
use App\Models\ProductVariant;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\HtmlString;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        $isGrid = $table->getLivewire() instanceof ListProducts && $table->getLivewire()->displayMode === 'grid';

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['primaryImage', 'variants.color'])
                ->withSum('variants', 'stock'))
            ->columns($isGrid ? static::gridColumns() : static::tableColumns())
            ->contentGrid($isGrid ? ['md' => 2, 'xl' => 3, '2xl' => 4] : null)
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder(__('admin.products.fields.code').' / '.__('admin.products.fields.product'))
            ->filters(static::filters())
            ->filtersFormColumns(2)
            ->recordActions([
                EditAction::make()->iconButton(),
                ActionGroup::make([
                    DeleteAction::make(),
                    RestoreAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    static::changeStatusBulkAction(),
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->paginated([12, 24, 48, 96])
            ->defaultPaginationPageOption(24);
    }

    /**
     * @return array<Column>
     */
    protected static function tableColumns(): array
    {
        return [
            static::imageColumn()
                ->imageSize(56)
                ->square()
                ->extraImgAttributes(['class' => 'qs-product-thumb']),
            static::nameColumn(),
            TextColumn::make('kind')
                ->label(__('admin.products.fields.kind'))
                ->badge()
                ->color('gray')
                ->formatStateUsing(fn (string $state): string => ProductForm::kindOptions()[$state] ?? $state)
                ->toggleable(),
            static::priceColumn(),
            static::stockColumn(),
            static::colorsColumn()
                ->label(__('admin.products.fields.colors'))
                ->toggleable(),
            TextColumn::make('sales_count')
                ->label(__('admin.products.fields.sales'))
                ->numeric()
                ->sortable()
                ->toggleable(),
            TextColumn::make('rating_avg')
                ->label(__('admin.products.fields.rating'))
                ->icon(Heroicon::Star)
                ->iconColor('gold')
                ->formatStateUsing(fn (float $state, Product $record): string => number_format($state, 1).' ('.$record->reviews_count.')')
                ->sortable()
                ->toggleable(),
            static::statusColumn(),
            IconColumn::make('is_new')
                ->label(__('admin.products.fields.is_new'))
                ->boolean()
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('created_at')
                ->label(__('admin.products.fields.created_at'))
                ->date()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];
    }

    /**
     * @return array<Column|Stack>
     */
    protected static function gridColumns(): array
    {
        return [
            Stack::make([
                static::imageColumn()
                    ->imageHeight('17rem')
                    ->imageWidth('100%')
                    ->extraImgAttributes(['class' => 'qs-product-card__img']),
                Stack::make([
                    static::nameColumn(),
                    Split::make([
                        static::priceColumn(),
                        static::stockColumn()->grow(false),
                    ]),
                    Split::make([
                        static::colorsColumn(),
                        static::statusColumn()->grow(false),
                    ]),
                ])->space(2)->extraAttributes(['class' => 'qs-product-card__body']),
            ])->space(3),
        ];
    }

    protected static function imageColumn(): ImageColumn
    {
        return ImageColumn::make('thumbnail')
            ->label(__('admin.products.fields.image'))
            ->state(fn (Product $record): ?string => $record->primaryImage ? url($record->primaryImage->url) : null)
            ->defaultImageUrl(asset('images/admin/product-placeholder.svg'));
    }

    protected static function nameColumn(): TextColumn
    {
        return TextColumn::make('name_ar')
            ->label(__('admin.products.fields.product'))
            ->state(fn (Product $record): string => Localized::pick($record->name_ar, $record->name_en))
            ->description(fn (Product $record): string => collect([$record->code, Localized::secondary($record->name_ar, $record->name_en)])->filter()->implode(' · '))
            ->weight(FontWeight::SemiBold)
            ->searchable(['name_ar', 'name_en', 'code', 'slug'])
            ->sortable(['name_ar'])
            ->wrap();
    }

    protected static function priceColumn(): TextColumn
    {
        $currency = __('admin.common.currency');

        return TextColumn::make('price')
            ->label(__('admin.products.fields.price'))
            ->formatStateUsing(fn (Product $record): string => number_format($record->isOnSale() ? $record->sale_price : $record->price, 2).' '.$currency)
            ->description(function (Product $record) use ($currency): ?HtmlString {
                $isOnSale = $record->isOnSale();
                $current = $isOnSale ? $record->sale_price : $record->price;
                $struck = $isOnSale ? $record->price : $record->compare_at_price;

                if (! $struck || $struck <= $current) {
                    return null;
                }

                return new HtmlString('<del class="qs-price-was">'.e(number_format($struck, 2).' '.$currency).'</del>');
            })
            ->color(fn (Product $record): ?string => $record->isOnSale() ? 'danger' : null)
            ->weight(FontWeight::SemiBold)
            ->sortable();
    }

    protected static function stockColumn(): TextColumn
    {
        return TextColumn::make('variants_sum_stock')
            ->label(__('admin.products.fields.total_stock'))
            ->state(fn (Product $record): int => (int) $record->variants_sum_stock)
            ->badge()
            ->color(fn (int $state): string => match (true) {
                $state === 0 => 'danger',
                $state <= Product::LOW_STOCK_THRESHOLD => 'warning',
                default => 'success',
            })
            ->tooltip(fn (int $state): string => __('admin.products.stock_states.'.static::stockState($state)))
            ->sortable();
    }

    protected static function colorsColumn(): ColorColumn
    {
        return ColorColumn::make('colors')
            ->state(fn (Product $record): array => $record->variants
                ->map(fn (ProductVariant $variant): ?string => $variant->color?->hex)
                ->filter()
                ->unique()
                ->values()
                ->all())
            ->wrap();
    }

    protected static function statusColumn(): TextColumn
    {
        return TextColumn::make('status')
            ->label(__('admin.products.fields.status'))
            ->badge()
            ->formatStateUsing(fn (string $state): string => ProductForm::statusOptions()[$state] ?? $state)
            ->color(fn (string $state): string => match ($state) {
                'active' => 'success',
                'archived' => 'warning',
                default => 'gray',
            });
    }

    public static function stockState(int $totalStock): string
    {
        return match (true) {
            $totalStock === 0 => 'out',
            $totalStock <= Product::LOW_STOCK_THRESHOLD => 'low',
            default => 'in',
        };
    }

    /**
     * @return array<Filter|SelectFilter|TernaryFilter|TrashedFilter>
     */
    protected static function filters(): array
    {
        return [
            SelectFilter::make('status')
                ->label(__('admin.products.fields.status'))
                ->options(ProductForm::statusOptions()),
            SelectFilter::make('kind')
                ->label(__('admin.products.fields.kind'))
                ->options(ProductForm::kindOptions()),
            SelectFilter::make('categories')
                ->label(__('admin.products.fields.categories'))
                ->relationship('categories', 'name_ar')
                ->getOptionLabelFromRecordUsing(fn (Category $category): string => Localized::pick($category->name_ar, $category->name_en))
                ->multiple()
                ->preload(),
            SelectFilter::make('fabric_id')
                ->label(__('admin.products.fields.fabric'))
                ->relationship('fabric', 'name_ar')
                ->getOptionLabelFromRecordUsing(fn (Fabric $fabric): string => Localized::pick($fabric->name_ar, $fabric->name_en))
                ->preload(),
            SelectFilter::make('stock')
                ->label(__('admin.products.filters.stock'))
                ->options(collect(['out', 'low', 'in'])
                    ->mapWithKeys(fn (string $state): array => [$state => __("admin.products.stock_states.{$state}")])
                    ->all())
                ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                    'out' => $query->whereTotalStock('=', 0),
                    'low' => $query->lowStock(),
                    'in' => $query->whereTotalStock('>', Product::LOW_STOCK_THRESHOLD),
                    default => $query,
                }),
            Filter::make('on_sale')
                ->label(__('admin.products.filters.on_sale'))
                ->toggle()
                ->query(fn (Builder $query): Builder => $query->onSale()),
            TernaryFilter::make('is_new')
                ->label(__('admin.products.fields.is_new')),
            TrashedFilter::make(),
        ];
    }

    protected static function changeStatusBulkAction(): BulkAction
    {
        return BulkAction::make('changeStatus')
            ->authorize(fn (): bool => ProductResource::userCan('update'))
            ->label(__('admin.products.actions.change_status'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->schema([
                Select::make('status')
                    ->label(__('admin.products.fields.status'))
                    ->options(ProductForm::statusOptions())
                    ->required(),
            ])
            ->action(function (Collection $records, array $data): void {
                Product::query()->whereKey($records->modelKeys())->update(['status' => $data['status']]);

                Notification::make()
                    ->title(__('admin.products.actions.status_changed'))
                    ->success()
                    ->send();
            })
            ->deselectRecordsAfterCompletion();
    }
}
