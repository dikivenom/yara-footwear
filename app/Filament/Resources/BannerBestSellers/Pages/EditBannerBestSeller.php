<?php

namespace App\Filament\Resources\BannerBestSellers\Pages;

use App\Filament\Resources\BannerBestSellers\BannerBestSellerResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBannerBestSeller extends EditRecord
{
    protected static string $resource = BannerBestSellerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
