<?php

namespace App\Filament\Resources\CollectionBanners;

use App\Filament\Resources\CollectionBanners\Pages\CreateCollectionBanner;
use App\Filament\Resources\CollectionBanners\Pages\EditCollectionBanner;
use App\Filament\Resources\CollectionBanners\Pages\ListCollectionBanners;
use App\Filament\Resources\CollectionBanners\Schemas\CollectionBannerForm;
use App\Filament\Resources\CollectionBanners\Tables\CollectionBannersTable;
use App\Models\CollectionBanner;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CollectionBannerResource extends Resource
{
    protected static ?string $model = CollectionBanner::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    public static function getNavigationLabel(): string
    {
        return 'Banner Koleksi';
    }

    public static function form(Schema $schema): Schema
    {
        return CollectionBannerForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CollectionBannersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCollectionBanners::route('/'),
            'create' => CreateCollectionBanner::route('/create'),
            'edit' => EditCollectionBanner::route('/{record}/edit'),
        ];
    }
}