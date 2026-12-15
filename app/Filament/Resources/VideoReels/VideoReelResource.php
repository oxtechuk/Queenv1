<?php

namespace App\Filament\Resources\VideoReels;

use App\Filament\Concerns\ChecksPanelPermissions;
use App\Filament\Navigation\AdminNavigationGroup;
use App\Filament\Resources\VideoReels\Pages\CreateVideoReel;
use App\Filament\Resources\VideoReels\Pages\EditVideoReel;
use App\Filament\Resources\VideoReels\Pages\ListVideoReels;
use App\Filament\Resources\VideoReels\Schemas\VideoReelForm;
use App\Filament\Resources\VideoReels\Tables\VideoReelsTable;
use App\Models\VideoReel;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class VideoReelResource extends Resource
{
    use ChecksPanelPermissions;

    public static function permissionArea(): string
    {
        return 'reels';
    }

    protected static ?string $model = VideoReel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFilm;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Marketing;

    protected static ?int $navigationSort = 35;

    public static function getModelLabel(): string
    {
        return __('admin.resources.reels.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.reels.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return VideoReelForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return VideoReelsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVideoReels::route('/'),
            'create' => CreateVideoReel::route('/create'),
            'edit' => EditVideoReel::route('/{record}/edit'),
        ];
    }
}
