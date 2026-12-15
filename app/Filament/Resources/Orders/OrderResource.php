<?php

namespace App\Filament\Resources\Orders;

use App\Filament\Concerns\ChecksPanelPermissions;
use App\Filament\Navigation\AdminNavigationGroup;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Orders\Schemas\OrderForm;
use App\Filament\Resources\Orders\Schemas\OrderInfolist;
use App\Filament\Resources\Orders\Tables\OrdersTable;
use App\Models\Order;
use App\Services\NavigationBadges;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class OrderResource extends Resource
{
    use ChecksPanelPermissions;

    public static function permissionArea(): string
    {
        return 'orders';
    }

    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Sales;

    protected static ?int $navigationSort = 10;

    public static function getModelLabel(): string
    {
        return __('admin.resources.orders.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.orders.plural');
    }

    public static function getNavigationBadge(): ?string
    {
        return NavigationBadges::badge('pending_orders');
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): string
    {
        return __('admin.badges.pending_orders');
    }

    public static function form(Schema $schema): Schema
    {
        return OrderForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OrdersTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return OrderInfolist::configure($schema);
    }

    /**
     * Orders come from the storefront checkout and are never created or deleted in the panel.
     */
    protected static function allows(string $ability, ?Model $record = null): bool
    {
        return ! in_array($ability, ['create', 'delete'], true);
    }

    /**
     * @return list<string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['number', 'customer_name', 'phone', 'tracking_number'];
    }

    public static function getGlobalSearchResultTitle(Model $record): string
    {
        /** @var Order $record */
        return $record->number;
    }

    /**
     * @return array<string, string>
     */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var Order $record */
        return [
            __('admin.orders.fields.customer') => $record->customer_name,
            __('admin.orders.fields.status') => OrderLabels::status($record->status),
            __('admin.orders.fields.total') => OrderLabels::money($record->total),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->with(['items.product.primaryImage', 'statusHistory.user', 'payments', 'promotion']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'view' => ViewOrder::route('/{record}'),
            'edit' => EditOrder::route('/{record}/edit'),
        ];
    }
}
