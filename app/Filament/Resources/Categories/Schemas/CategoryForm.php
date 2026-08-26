<?php

namespace App\Filament\Resources\Categories\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                FileUpload::make('icon')
                    ->image()
                    ->directory('categories')
                    ->disk('public')
                    ->imageEditor() 
                    ->hint('Gunakan gambar persegi (1:1)')
                    ->helperText('Format: JPG/PNG/WebP, maksimal 1MB')
                    ->required(),
            ]);
    }
}
