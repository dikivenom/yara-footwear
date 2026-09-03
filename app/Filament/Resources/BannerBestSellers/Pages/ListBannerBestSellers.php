<?php

namespace App\Filament\Resources\BannerBestSellers\Pages;

use App\Filament\Resources\BannerBestSellers\BannerBestSellerResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBannerBestSellers extends ListRecords
{
    protected static string $resource = BannerBestSellerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
