<?php

namespace App\Filament\Resources\BannerBestSellers;

use App\Filament\Resources\BannerBestSellers\Pages\CreateBannerBestSeller;
use App\Filament\Resources\BannerBestSellers\Pages\EditBannerBestSeller;
use App\Filament\Resources\BannerBestSellers\Pages\ListBannerBestSellers;
use App\Filament\Resources\BannerBestSellers\Schemas\BannerBestSellerForm;
use App\Filament\Resources\BannerBestSellers\Tables\BannerBestSellersTable;
use App\Models\BannerBestSeller;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class BannerBestSellerResource extends Resource
{
    protected static ?string $model = BannerBestSeller::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    public static function form(Schema $schema): Schema
    {
        return BannerBestSellerForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BannerBestSellersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBannerBestSellers::route('/'),
            'create' => CreateBannerBestSeller::route('/create'),
            'edit' => EditBannerBestSeller::route('/{record}/edit'),
        ];
    }
}
