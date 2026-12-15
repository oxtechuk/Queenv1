<?php

namespace App\Filament\Resources\MenuItems;

use App\Filament\Concerns\ChecksPanelPermissions;
use App\Filament\Navigation\AdminNavigationGroup;
use App\Filament\Resources\MenuItems\Pages\ManageMenuItems;
use App\Models\MenuItem;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class MenuItemResource extends Resource
{
    use ChecksPanelPermissions;

    public static function permissionArea(): string
    {
        return 'menu';
    }

    protected static ?string $model = MenuItem::class;

    protected static ?string $slug = 'menu';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Marketing;

    protected static ?int $navigationSort = 40;

    public static function getModelLabel(): string
    {
        return __('admin.resources.menu_items.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.menu_items.plural');
    }

    protected static function label(string $key): string
    {
        return __("admin.menu.fields.{$key}");
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('parent_id')
                    ->label(static::label('parent'))
                    ->helperText(__('admin.menu.hints.parent'))
                    ->options(fn (?MenuItem $record): array => MenuItem::query()
                        ->whereNull('parent_id')
                        ->when($record, fn (Builder $query) => $query->whereKeyNot($record->getKey()))
                        ->orderBy('sort_order')
                        ->pluck('label', 'id')
                        ->all())
                    ->native(false)
                    ->live(),
                TextInput::make('column_title')
                    ->label(static::label('column_title'))
                    ->helperText(__('admin.menu.hints.column_title'))
                    ->maxLength(100)
                    ->visible(fn (Get $get): bool => filled($get('parent_id'))),
                TextInput::make('label')
                    ->label(static::label('label'))
                    ->required()
                    ->maxLength(100),
                TextInput::make('url')
                    ->label(static::label('url'))
                    ->required()
                    ->maxLength(255)
                    ->extraInputAttributes(['dir' => 'ltr']),
                Toggle::make('highlight')
                    ->label(static::label('highlight')),
                TextInput::make('sort_order')
                    ->label(static::label('sort_order'))
                    ->numeric()
                    ->integer()
                    ->default(0),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('parent')->withCount('children'))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->paginated(false)
            ->columns([
                TextColumn::make('label')
                    ->label(static::label('label'))
                    ->weight(fn (MenuItem $record): FontWeight => $record->parent_id ? FontWeight::Normal : FontWeight::SemiBold)
                    ->description(fn (MenuItem $record): string => $record->parent
                        ? $record->parent->label.($record->column_title ? ' › '.$record->column_title : '')
                        : __('admin.menu.top_level'))
                    ->searchable(),
                TextColumn::make('url')
                    ->label(static::label('url'))
                    ->fontFamily('mono')
                    ->size('sm'),
                TextColumn::make('children_count')
                    ->label(static::label('children'))
                    ->badge()
                    ->color('gray')
                    ->alignCenter(),
                IconColumn::make('highlight')
                    ->label(static::label('highlight'))
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('parent_id')
                    ->label(static::label('parent'))
                    ->options(fn (): array => MenuItem::query()->whereNull('parent_id')->orderBy('sort_order')->pluck('label', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->where('parent_id', $data['value'])
                        : $query),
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

    public static function getPages(): array
    {
        return [
            'index' => ManageMenuItems::route('/'),
        ];
    }
}
