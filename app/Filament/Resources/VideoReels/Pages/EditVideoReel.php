<?php

namespace App\Filament\Resources\VideoReels\Pages;

use App\Filament\Resources\VideoReels\VideoReelResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditVideoReel extends EditRecord
{
    protected static string $resource = VideoReelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
