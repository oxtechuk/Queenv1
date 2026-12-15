<?php

namespace App\Filament\Resources\Customers;

use App\Filament\Concerns\ChecksPanelPermissions;
use App\Filament\Navigation\AdminNavigationGroup;
use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\Customers\RelationManagers\AddressesRelationManager;
use App\Filament\Resources\Customers\RelationManagers\OrdersRelationManager;
use App\Filament\Resources\Customers\RelationManagers\WishlistRelationManager;
use App\Filament\Resources\Customers\Schemas\CustomerForm;
use App\Filament\Resources\Customers\Schemas\CustomerInfolist;
use App\Filament\Resources\Customers\Tables\CustomersTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class CustomerResource extends Resource
{
    use ChecksPanelPermissions;

    public static function permissionArea(): string
    {
        return 'customers';
    }

    protected static ?string $model = User::class;

    protected static ?string $slug = 'customers';

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Customers;

    protected static ?int $navigationSort = 10;

    public static function getModelLabel(): string
    {
        return __('admin.resources.customers.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.customers.plural');
    }

    /**
     * @return Builder<User>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->customers()->withOrderStats();
    }

    /**
     * @return list<string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'phone', 'email'];
    }

    /**
     * @return array<string, string>
     */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var User $record */
        return array_filter([
            __('admin.customers.fields.phone') => $record->phone,
            __('admin.customers.fields.email') => $record->email,
        ]);
    }

    /**
     * Customers register on the storefront; the panel only views and edits them.
     */
    protected static function allows(string $ability, ?Model $record = null): bool
    {
        return ! in_array($ability, ['create', 'delete'], true);
    }

    public static function form(Schema $schema): Schema
    {
        return CustomerForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CustomerInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CustomersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            OrdersRelationManager::class,
            AddressesRelationManager::class,
            WishlistRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),
            'view' => ViewCustomer::route('/{record}'),
            'edit' => EditCustomer::route('/{record}/edit'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function segmentOptions(): array
    {
        return collect(User::SEGMENTS)
            ->mapWithKeys(fn (string $segment): array => [$segment => __("admin.customers.segments.{$segment}")])
            ->all();
    }

    public static function segmentColor(string $segment): string
    {
        return match ($segment) {
            'vip' => 'gold',
            'loyal' => 'success',
            'new' => 'info',
            'inactive' => 'danger',
            default => 'gray',
        };
    }
}
