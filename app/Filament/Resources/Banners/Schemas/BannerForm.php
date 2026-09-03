<?php

namespace App\Filament\Resources\Banners\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BannerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Gambar Banner')
                ->description('Gambar Mobile dan Desktop wajib diisi keduanya.')
                ->schema([
                    FileUpload::make('image_mobile')
                        ->label('Gambar Mobile')
                        ->image()
                        ->directory('banners/mobile')
                        ->disk('public')
                        ->required()
                        ->imageEditor()
                        ->imageEditorAspectRatios(['9:13'])
                        ->imagePreviewHeight('250')
                        ->hint('Rasio 9:13 — contoh: 900 × 1300 px'),

                    FileUpload::make('image_desktop')
                        ->label('Gambar Desktop')
                        ->image()
                        ->directory('banners/desktop')
                        ->disk('public')
                        ->required()
                        ->imageEditor()
                        ->imageEditorAspectRatios(['21:5'])
                        ->imagePreviewHeight('150')
                        ->hint('Rasio 21:5 — contoh: 2100 × 500 px'),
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
                        ->minValue(1)
                        ->default(1)
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->validationMessages([
                            'unique' => 'Urutan :input sudah terisi.',
                        ])
                        ->helperText('Angka lebih kecil tampil lebih dulu.'),
                ]),
        ]);
    }
}