<?php

namespace App\Filament\Resources\Colors;

use App\Filament\Concerns\ChecksPanelPermissions;
use App\Filament\Navigation\AdminNavigationGroup;
use App\Filament\Resources\Colors\Pages\ManageColors;
use App\Filament\Support\Localized;
use App\Models\Color;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ColorResource extends Resource
{
    use ChecksPanelPermissions;

    public static function permissionArea(): string
    {
        return 'colors';
    }

    protected static ?string $model = Color::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Catalog;

    protected static ?int $navigationSort = 40;

    public static function getModelLabel(): string
    {
        return __('admin.resources.colors.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.colors.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('name_ar')
                    ->label(__('admin.catalog.fields.name_ar'))
                    ->required()
                    ->maxLength(100),
                TextInput::make('name_en')
                    ->label(__('admin.catalog.fields.name_en'))
                    ->maxLength(100),
                TextInput::make('key')
                    ->label(__('admin.catalog.fields.key'))
                    ->helperText(__('admin.catalog.hints.key'))
                    ->required()
                    ->alphaDash()
                    ->maxLength(50)
                    ->unique(ignoreRecord: true),
                ColorPicker::make('hex')
                    ->label(__('admin.catalog.fields.hex'))
                    ->hex()
                    ->required(),
                TextInput::make('sort_order')
                    ->label(__('admin.catalog.fields.sort_order'))
                    ->numeric()
                    ->integer()
                    ->default(0),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount('variants'))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->paginated(false)
            ->columns([
                ColorColumn::make('hex')
                    ->label('')
                    ->grow(false),
                TextColumn::make('name_ar')
                    ->label(__('admin.catalog.fields.name_ar'))
                    ->state(fn (Color $record): string => Localized::pick($record->name_ar, $record->name_en))
                    ->description(fn (Color $record): string => $record->key)
                    ->weight(FontWeight::SemiBold)
                    ->searchable(['name_ar', 'name_en', 'key']),
                TextColumn::make('hex')
                    ->label(__('admin.catalog.fields.hex'))
                    ->fontFamily('mono')
                    ->copyable(),
                TextColumn::make('variants_count')
                    ->label(__('admin.catalog.fields.products_count'))
                    ->badge()
                    ->color('gray'),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
                DeleteAction::make()
                    ->iconButton()
                    ->hidden(fn (Color $record): bool => $record->variants_count > 0),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageColors::route('/'),
        ];
    }
}
