<?php

namespace App\Filament\Resources\Banners\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class BannerForm
{
    public static function configure(Schema $schema): Schema
    {
         return $schema
            ->components([
                TextInput::make('title'),

                FileUpload::make('image_mobile')
                  ->label('Gambar Mobile (900 × 1300 px | rasio 9:13)')
                    ->image()
                    ->disk('public')
                    ->directory('banners')
                    ->imageEditor()
                    ->imageEditorAspectRatios(['9:13'])
                    ->required(),

                FileUpload::make('image_desktop')
               ->label('Gambar Desktop (2100 × 500 px | rasio 21:5)')
                    ->image()
                    ->disk('public')
                    ->directory('banners')
                    ->imageEditor()
                    ->imageEditorAspectRatios(['21:5'])
                    ->required(),

                TextInput::make('link'),
                TextInput::make('location')
                    ->required()
                    ->default('best_seller'),
                Toggle::make('is_active')
                    ->required(),
                TextInput::make('sort_order')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }
}
