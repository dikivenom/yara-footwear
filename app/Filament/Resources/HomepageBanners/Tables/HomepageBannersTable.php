<?php

namespace App\Filament\Resources\HomepageBanners\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class HomepageBannersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')
                    ->disk('public')
                    ->label('Image'),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('View')
                    ->icon('heroicon-o-eye'),
                EditAction::make(),
                DeleteAction::make()
                    ->label('Hapus')
                    ->icon('heroicon-o-trash')
                    ->before(function ($record) {
                        if ($record->image_mobile) {
                            Storage::disk('public')->delete($record->image_mobile);
                        }
                        if ($record->image_desktop) {
                            Storage::disk('public')->delete($record->image_desktop);
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->action(function ($records) {
                            foreach ($records as $record) {
                                if ($record->image_mobile) {
                                    Storage::disk('public')->delete($record->image_mobile);
                                }
                                if ($record->image_desktop) {
                                    Storage::disk('public')->delete($record->image_desktop);
                                }
                                $record->delete();
                            }
                        }),
                ]),
            ]);
    }
}
