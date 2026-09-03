<?php

namespace App\Filament\Resources\CollectionBanners\Pages;

use App\Filament\Resources\CollectionBanners\CollectionBannerResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCollectionBanner extends EditRecord
{
    protected static string $resource = CollectionBannerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
