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
                        ->imageEditorAspectRatios(['1:1'])
                        ->imagePreviewHeight('200')
                        ->hint('Rasio 1:1 — contoh: 800 × 800 px'),

                    FileUpload::make('image_right')
                        ->label('Gambar Kanan')
                        ->image()
                        ->directory('banners/best-seller')
                        ->disk('public')
                        ->required()
                        ->imageEditor()
                        ->imageEditorAspectRatios(['1:1'])
                        ->imagePreviewHeight('200')
                        ->hint('Rasio 1:1 — contoh: 800 × 800 px'),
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

            Section::make('Urutan')
                ->schema([
                    TextInput::make('sort_order')
                        ->label('Urutan Tampilan')
                        ->numeric()
                        ->default(0)
                        ->required()
                        ->helperText('Angka lebih kecil tampil lebih dulu.'),
                ])
        ]);
    }
}