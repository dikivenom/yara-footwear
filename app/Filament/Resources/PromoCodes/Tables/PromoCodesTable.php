<?php

namespace App\Filament\Resources\PromoCodes\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PromoCodesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode Promo')
                    ->searchable()
                    ->weight('bold')
                    ->copyable()
                    ->copyMessage('Kode disalin!'),

                TextColumn::make('discount_target')
                    ->label('Jenis Diskon')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'product' => 'Harga Produk',
                        'shipping' => 'Ongkos Kirim',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'product' => 'info',
                        'shipping' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('discount_value')
                    ->label('Nilai Diskon')
                    ->state(function ($record): string {
                        if ($record->discount_target === 'product') {
                            return match ($record->product_discount_type) {
                                'fixed' => 'Rp ' . number_format($record->product_discount_value, 0, ',', '.'),
                                'percentage' => $record->product_discount_value . '%',
                                default => '-',
                            };
                        }

                        if ($record->discount_target === 'shipping') {
                            return match ($record->shipping_discount_type) {
                                'free' => 'Gratis Ongkir',
                                'fixed' => 'Rp ' . number_format($record->shipping_discount_value, 0, ',', '.'),
                                'percentage' => $record->shipping_discount_value . '%',
                                default => '-',
                            };
                        }

                        return '-';
                    }),

                TextColumn::make('max_shipping_discount')
                    ->label('Maks. Subsidi Ongkir')
                    ->state(function ($record): string {
                        if ($record->discount_target !== 'shipping') {
                            return '-';
                        }

                        if (!in_array($record->shipping_discount_type, ['free', 'percentage'])) {
                            return '-';
                        }

                        return $record->max_shipping_discount
                            ? 'Rp ' . number_format($record->max_shipping_discount, 0, ',', '.')
                            : 'Tanpa batas';
                    })
                    ->toggleable(),

                TextColumn::make('min_order')
                    ->label('Minimal Belanja')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state, 0, ',', '.'))
                    ->sortable(),

                TextColumn::make('usage')
                    ->label('Pemakaian')
                    ->state(fn ($record) => $record->max_usage
                        ? "{$record->used_count} / {$record->max_usage}"
                        : "{$record->used_count} / Tanpa batas")
                    ->description(fn ($record) => $record->max_usage && $record->used_count >= $record->max_usage
                        ? 'Kuota habis'
                        : null)
                    ->color(fn ($record) => $record->max_usage && $record->used_count >= $record->max_usage
                        ? 'danger'
                        : 'gray'),

                TextColumn::make('status')
                    ->label('Status')
                    ->state(function ($record): string {
                        $now = now();

                        if ($record->max_usage && $record->used_count >= $record->max_usage) {
                            return 'Kuota Habis';
                        }

                        if ($record->end_date && $now->gt($record->end_date)) {
                            return 'Kedaluwarsa';
                        }

                        if ($record->start_date && $now->lt($record->start_date)) {
                            return 'Belum Dimulai';
                        }

                        return 'Aktif';
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Aktif' => 'success',
                        'Belum Dimulai' => 'warning',
                        'Kedaluwarsa', 'Kuota Habis' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('start_date')
                    ->label('Mulai Berlaku')
                    ->dateTime('d M Y, H:i')
                    ->placeholder('Langsung aktif')
                    ->sortable(),

                TextColumn::make('end_date')
                    ->label('Berakhir Pada')
                    ->dateTime('d M Y, H:i')
                    ->placeholder('Tidak ada batas')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Dibuat Pada')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->label('Diperbarui Pada')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Ubah'),

                DeleteAction::make()
                    ->label('Hapus')
                    ->requiresConfirmation()
                    ->modalHeading('Hapus Kode Promo')
                    ->modalDescription('Yakin ingin menghapus kode promo ini? Tindakan ini tidak bisa dibatalkan.')
                    ->modalSubmitActionLabel('Ya, Hapus'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label('Hapus Terpilih'),
                ]),
            ]);
    }
}