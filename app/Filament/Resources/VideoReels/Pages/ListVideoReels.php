<?php

namespace App\Filament\Resources\VideoReels\Pages;

use App\Filament\Resources\VideoReels\VideoReelResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListVideoReels extends ListRecords
{
    protected static string $resource = VideoReelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
