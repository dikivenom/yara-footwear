<?php

namespace App\Filament\Resources\BannerBestSellers\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BannerBestSellerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Gambar Banner')
                ->description('2 gambar akan tampil berdampingan di desktop dan mobile.')
                ->schema([
                    FileUpload::make('image_left')
                        ->label('Gambar Kiri')
                        ->image()
                        ->directory('banners/best-seller')
                        ->disk('public')
                        ->required()
                        ->imageEditor()
->imageEditorAspectRatios(['16:9'])
->imagePreviewHeight('200')
->hint('Rasio 16:9 — contoh: 800 × 450 px'),

                    FileUpload::make('image_right')
                        ->label('Gambar Kanan')
                        ->image()
                        ->directory('banners/best-seller')
                        ->disk('public')
                        ->required()
                        ->imageEditor()
->imageEditorAspectRatios(['16:9'])
->imagePreviewHeight('200')
->hint('Rasio 16:9 — contoh: 800 × 450 px'),
                ])
                ->columns(2)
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