<?php

namespace App\Filament\Resources\Staff;

use App\Filament\Concerns\ChecksPanelPermissions;
use App\Filament\Navigation\AdminNavigationGroup;
use App\Filament\Resources\Staff\Pages\CreateStaff;
use App\Filament\Resources\Staff\Pages\EditStaff;
use App\Filament\Resources\Staff\Pages\ListStaff;
use App\Filament\Support\AccessLabels;
use App\Models\User;
use App\Services\AdminPermissions;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;
use UnitEnum;

class StaffResource extends Resource
{
    use ChecksPanelPermissions;

    protected static ?string $model = User::class;

    protected static ?string $slug = 'staff';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Administration;

    protected static ?int $navigationSort = 10;

    public static function permissionArea(): string
    {
        return 'staff';
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.staff.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.staff.plural');
    }

    /**
     * @return Builder<User>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->staff()->with('roles');
    }

    /**
     * Only super admins touch super admin accounts, nobody deletes themselves,
     * and the last super admin always stays.
     */
    protected static function allows(string $ability, ?Model $record = null): bool
    {
        if (! $record instanceof User || ! in_array($ability, ['update', 'delete'], true)) {
            return true;
        }

        if (! static::canManageAccount($record)) {
            return false;
        }

        return $ability !== 'delete'
            || (! $record->is(auth()->user()) && ! static::isLastSuperAdmin($record));
    }

    protected static function canManageAccount(User $record): bool
    {
        return ! $record->isSuperAdmin() || (bool) auth()->user()?->isSuperAdmin();
    }

    public static function isLastSuperAdmin(User $user): bool
    {
        return $user->isSuperAdmin()
            && User::query()->staff()->role(AdminPermissions::SUPER_ADMIN)->count() <= 1;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('admin.access.fields.name'))
                            ->required()
                            ->maxLength(150),
                        TextInput::make('email')
                            ->label(__('admin.access.fields.email'))
                            ->email()
                            ->required()
                            ->maxLength(150)
                            ->unique(ignoreRecord: true),
                        TextInput::make('phone')
                            ->label(__('admin.access.fields.phone'))
                            ->tel()
                            ->maxLength(30)
                            ->unique(ignoreRecord: true),
                        TextInput::make('password')
                            ->label(__('admin.access.fields.password'))
                            ->helperText(fn (string $operation): ?string => $operation === 'edit' ? __('admin.access.fields.password_hint') : null)
                            ->password()
                            ->revealable()
                            ->minLength(8)
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state)),
                    ])
                    ->columnSpanFull(),
                Section::make(__('admin.access.fields.roles'))
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->schema([
                        CheckboxList::make('roles')
                            ->hiddenLabel()
                            ->relationship(
                                'roles',
                                'name',
                                fn (Builder $query): Builder => auth()->user()?->isSuperAdmin()
                                    ? $query
                                    : $query->where('name', '!=', AdminPermissions::SUPER_ADMIN),
                            )
                            ->getOptionLabelFromRecordUsing(fn (Role $role): string => AccessLabels::role($role->name))
                            ->columns(['default' => 1, 'md' => 3])
                            ->required()
                            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                if (auth()->user()?->isSuperAdmin()) {
                                    return;
                                }

                                $superAdminId = Role::findByName(AdminPermissions::SUPER_ADMIN, config('auth.defaults.guard', 'web'))->getKey();

                                if (in_array($superAdminId, array_map('intval', (array) $value), true)) {
                                    $fail(__('admin.access.hints.super_admin'));
                                }
                            }),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label(__('admin.access.fields.name'))
                    ->weight(FontWeight::SemiBold)
                    ->description(fn (User $record): ?string => $record->email)
                    ->searchable(['name', 'email', 'phone']),
                TextColumn::make('roles.name')
                    ->label(__('admin.access.fields.roles'))
                    ->formatStateUsing(fn (string $state): string => AccessLabels::role($state))
                    ->badge()
                    ->color(fn (string $state): string => $state === AdminPermissions::SUPER_ADMIN ? 'gold' : 'primary'),
                TextColumn::make('phone')
                    ->label(__('admin.access.fields.phone'))
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label(__('admin.access.fields.created_at'))
                    ->date()
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStaff::route('/'),
            'create' => CreateStaff::route('/create'),
            'edit' => EditStaff::route('/{record}/edit'),
        ];
    }
}
