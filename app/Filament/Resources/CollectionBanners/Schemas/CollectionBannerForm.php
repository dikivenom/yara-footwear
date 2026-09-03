<?php

namespace App\Filament\Resources\CollectionBanners\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CollectionBannerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Gambar Banner')
                ->schema([
                    FileUpload::make('image')
                        ->label('Gambar Banner')
                        ->image()
                        ->directory('banners/collection')
                        ->disk('public')
                        ->required()
                        ->imageEditor()
                        ->imageEditorAspectRatios(['1:1'])
                        ->imagePreviewHeight('300')
                        ->hint('Rasio 1:1 — contoh: 800 × 800 px'),
                ])
                ->columnSpanFull(),

            Section::make('Link')
                ->schema([
                    TextInput::make('link')
                        ->label('Link Tujuan')
                        ->placeholder('https://... atau /produk')
                        ->url()
                        ->nullable(),
                ]),
        ]); 
    }
}