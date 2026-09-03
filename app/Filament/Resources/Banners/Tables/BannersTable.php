<?php

namespace App\Filament\Resources\Banners\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BannersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_desktop')
                    ->label('Preview')
                    ->disk('public')
                    ->width(120)
                    ->height(40),

                TextColumn::make('location')
                    ->label('Posisi')
                    ->badge()
                    ->formatStateUsing(fn(string $state) => match ($state) {
                        'homepage'    => 'Homepage',
                        'best_seller' => 'Best Seller',
                        default       => $state,
                    })
                    ->color(fn(string $state) => match ($state) {
                        'homepage'    => 'info',
                        'best_seller' => 'success',
                        default       => 'gray',
                    }),

                TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('sort_order')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}