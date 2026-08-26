<?php

namespace App\Filament\Resources\HomepageBanners\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class HomepageBannersForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                FileUpload::make('image')
                    ->label('Banner Image (rasio 2:1, contoh: 1200x600)')
                    ->disk('public')
                    ->directory('homepage-banners')
                    ->image()
                    ->required(),

                TextInput::make('link')
                    ->label('Link URL')
                    ->placeholder('https://... atau /products')
                    ->nullable(),

                TextInput::make('sort_order')
                    ->label('Urutan')
                    ->numeric()
                    ->default(0),

                Toggle::make('is_sale')
                    ->label('Tampil di Halaman Sale'),
            ]);
    }
}