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
                FileUpload::make('image_mobile')
                    ->label('Gambar Mobile (rasio 9:13)')
                    ->disk('public')
                    ->directory('homepage-banners')
                    ->image()
                    ->imageEditor()
                    ->imageEditorAspectRatios(['9:13'])
                    ->required(),

                FileUpload::make('image_desktop')
                    ->label('Gambar Desktop (rasio 21:5)')
                    ->disk('public')
                    ->directory('homepage-banners')
                    ->image()
                    ->imageEditor()
                    ->imageEditorAspectRatios(['21:5'])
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