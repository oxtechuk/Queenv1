<?php

namespace App\Filament\Resources\Settings;

use App\Filament\Concerns\ChecksPanelPermissions;
use App\Filament\Navigation\AdminNavigationGroup;
use App\Filament\Resources\Settings\Pages\CreateSetting;
use App\Filament\Resources\Settings\Pages\EditSetting;
use App\Filament\Resources\Settings\Pages\ListSettings;
use App\Filament\Resources\Settings\Schemas\SettingForm;
use App\Filament\Resources\Settings\Tables\SettingsTable;
use App\Models\Setting;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class SettingResource extends Resource
{
    use ChecksPanelPermissions;

    public static function permissionArea(): string
    {
        return 'settings';
    }

    /**
     * Raw key/value editing is for super admins only; everyone else uses the store settings page.
     */
    protected static function allows(string $ability, ?Model $record = null): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    protected static ?string $model = Setting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Settings;

    protected static ?int $navigationSort = 95;

    public static function getModelLabel(): string
    {
        return __('admin.resources.settings.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.settings.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return SettingForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SettingsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSettings::route('/'),
            'create' => CreateSetting::route('/create'),
            'edit' => EditSetting::route('/{record}/edit'),
        ];
    }
}
