<?php

namespace App\Filament\Resources\HomepageBanners;

use App\Filament\Resources\HomepageBanners\Pages\CreateHomepageBanners;
use App\Filament\Resources\HomepageBanners\Pages\EditHomepageBanners;
use App\Filament\Resources\HomepageBanners\Pages\ListHomepageBanners;
use App\Filament\Resources\HomepageBanners\Schemas\HomepageBannersForm;
use App\Filament\Resources\HomepageBanners\Tables\HomepageBannersTable;
use App\Models\HeroCarousel;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class HomepageBannersResource extends Resource
{
    protected static ?string $model = HeroCarousel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?string $navigationLabel = 'Homepage Banner';

    protected static ?string $modelLabel = 'Homepage Banner';

    protected static ?string $pluralModelLabel = 'Homepage Banner';

    public static function form(Schema $schema): Schema
    {
        return HomepageBannersForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HomepageBannersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHomepageBanners::route('/'),
            'create' => CreateHomepageBanners::route('/create'),
            'edit' => EditHomepageBanners::route('/{record}/edit'),
        ];
    }
}