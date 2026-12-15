<?php

namespace App\Filament\Resources\Sizes;

use App\Filament\Concerns\ChecksPanelPermissions;
use App\Filament\Navigation\AdminNavigationGroup;
use App\Filament\Resources\Sizes\Pages\ManageSizes;
use App\Models\Size;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class SizeResource extends Resource
{
    use ChecksPanelPermissions;

    public static function permissionArea(): string
    {
        return 'sizes';
    }

    protected static ?string $model = Size::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsUpDown;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Catalog;

    protected static ?int $navigationSort = 50;

    public static function getModelLabel(): string
    {
        return __('admin.resources.sizes.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.sizes.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('label')
                    ->label(__('admin.catalog.fields.label'))
                    ->required()
                    ->maxLength(50)
                    ->unique(ignoreRecord: true),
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
                TextColumn::make('label')
                    ->label(__('admin.catalog.fields.label'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable(),
                TextColumn::make('variants_count')
                    ->label(__('admin.catalog.fields.products_count'))
                    ->badge()
                    ->color('gray'),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
                DeleteAction::make()
                    ->iconButton()
                    ->hidden(fn (Size $record): bool => $record->variants_count > 0),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSizes::route('/'),
        ];
    }
}
