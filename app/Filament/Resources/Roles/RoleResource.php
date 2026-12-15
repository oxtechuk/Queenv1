<?php

namespace App\Filament\Resources\Roles;

use App\Filament\Concerns\ChecksPanelPermissions;
use App\Filament\Navigation\AdminNavigationGroup;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Support\AccessLabels;
use App\Services\AdminPermissions;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Unique;
use Spatie\Permission\Models\Role;
use UnitEnum;

class RoleResource extends Resource
{
    use ChecksPanelPermissions;

    protected static ?string $model = Role::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Administration;

    protected static ?int $navigationSort = 20;

    public static function permissionArea(): string
    {
        return 'roles';
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.roles.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.roles.plural');
    }

    /**
     * The super admin role always holds every permission and cannot be changed,
     * and a role still assigned to someone cannot be deleted.
     */
    protected static function allows(string $ability, ?Model $record = null): bool
    {
        if (! $record instanceof Role || ! in_array($ability, ['update', 'delete'], true)) {
            return true;
        }

        if ($record->name === AdminPermissions::SUPER_ADMIN) {
            return false;
        }

        return $ability !== 'delete' || ! $record->users()->exists();
    }

    public static function form(Schema $schema): Schema
    {
        $sections = collect(AccessLabels::groupedPermissions())
            ->map(fn (array $options, string $area): Section => Section::make(AccessLabels::area($area))
                ->compact()
                ->schema([
                    CheckboxList::make("permission_groups.{$area}")
                        ->hiddenLabel()
                        ->options($options)
                        ->columns(['default' => 2, 'md' => 4])
                        ->bulkToggleable(),
                ]))
            ->values()
            ->all();

        return $schema
            ->components([
                Section::make()
                    ->schema([
                        TextInput::make('name')
                            ->label(__('admin.access.fields.role_name'))
                            ->helperText(__('admin.access.fields.role_name_hint'))
                            ->required()
                            ->alphaDash()
                            ->maxLength(100)
                            ->unique(
                                table: Role::class,
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('guard_name', config('auth.defaults.guard', 'web')),
                            ),
                    ]),
                Grid::make(['default' => 1, 'lg' => 2])->schema($sections),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount(['permissions', 'users']))
            ->columns([
                TextColumn::make('name')
                    ->label(__('admin.resources.roles.single'))
                    ->formatStateUsing(fn (string $state): string => AccessLabels::role($state))
                    ->description(fn (Role $record): string => $record->name === AdminPermissions::SUPER_ADMIN
                        ? __('admin.access.hints.super_admin')
                        : $record->name)
                    ->weight(FontWeight::SemiBold)
                    ->searchable(),
                TextColumn::make('permissions_count')
                    ->label(__('admin.access.fields.permissions_count'))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('users_count')
                    ->label(__('admin.access.fields.users_count'))
                    ->badge()
                    ->color('primary'),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton(),
            ]);
    }

    /**
     * Flattens the grouped checkbox state into allowed permission names.
     *
     * @param  array<string, list<string>|null>  $groups
     * @return list<string>
     */
    public static function permissionsFromGroups(array $groups): array
    {
        return array_values(array_intersect(
            collect($groups)->flatten()->filter()->unique()->all(),
            AdminPermissions::all(),
        ));
    }

    /**
     * @param  list<string>  $permissions
     * @return array<string, list<string>>
     */
    public static function groupsFromPermissions(array $permissions): array
    {
        return collect(AccessLabels::groupedPermissions())
            ->map(fn (array $options): array => array_values(array_intersect(array_keys($options), $permissions)))
            ->all();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }
}
