<?php

namespace App\Filament\Resources\Fabrics;

use App\Filament\Concerns\ChecksPanelPermissions;
use App\Filament\Navigation\AdminNavigationGroup;
use App\Filament\Resources\Fabrics\Pages\ManageFabrics;
use App\Models\Fabric;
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

class FabricResource extends Resource
{
    use ChecksPanelPermissions;

    public static function permissionArea(): string
    {
        return 'fabrics';
    }

    protected static ?string $model = Fabric::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Catalog;

    protected static ?int $navigationSort = 60;

    public static function getModelLabel(): string
    {
        return __('admin.resources.fabrics.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.fabrics.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('name_ar')
                    ->label(__('admin.catalog.fields.name_ar'))
                    ->required()
                    ->maxLength(100)
                    ->unique(ignoreRecord: true),
                TextInput::make('name_en')
                    ->label(__('admin.catalog.fields.name_en'))
                    ->maxLength(100),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount('products'))
            ->defaultSort('name_ar')
            ->paginated(false)
            ->columns([
                TextColumn::make('name_ar')
                    ->label(__('admin.catalog.fields.name_ar'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable(),
                TextColumn::make('name_en')
                    ->label(__('admin.catalog.fields.name_en'))
                    ->placeholder('—'),
                TextColumn::make('products_count')
                    ->label(__('admin.catalog.fields.products_count'))
                    ->badge()
                    ->color('gray'),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageFabrics::route('/'),
        ];
    }
}
