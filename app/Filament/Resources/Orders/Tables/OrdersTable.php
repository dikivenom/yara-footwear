<?php

namespace App\Filament\Resources\Orders\Tables;

use Aliziodev\Biteship\Facades\Biteship;
use App\Jobs\CreateBiteshipShipment;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order_code')
                    ->label('Kode Order')
                    ->searchable()
                    ->copyable()
                    ->weight('bold'),

                TextColumn::make('name')->label('Pelanggan')->searchable(),

                TextColumn::make('grand_total')
                    ->label('Total')
                    ->money('IDR', locale: 'id')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Order::STATUS_PENDING              => 'warning',
                        Order::STATUS_PAID, Order::STATUS_PROCESSING => 'info',
                        Order::STATUS_SHIPPED               => 'primary',
                        Order::STATUS_COMPLETED             => 'success',
                        Order::STATUS_CANCELLED, Order::STATUS_EXPIRED => 'danger',
                        default                => 'gray',
                    }),

                TextColumn::make('payment_status')
                    ->label('Pembayaran')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'paid'    => 'success',
                        'pending' => 'warning',
                        'failed'  => 'danger',
                        default   => 'gray',
                    }),

                TextColumn::make('payment_type')
                    ->label('Metode')
                    ->formatStateUsing(fn (?string $state) => $state ? strtoupper($state) : '-')
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    Order::STATUS_PENDING    => 'Menunggu Pembayaran',
                    Order::STATUS_PAID       => 'Dibayar',
                    Order::STATUS_PROCESSING => 'Diproses',
                    Order::STATUS_SHIPPED    => 'Dikirim',
                    Order::STATUS_COMPLETED  => 'Selesai',
                    Order::STATUS_CANCELLED  => 'Dibatalkan',
                    Order::STATUS_EXPIRED    => 'Kedaluwarsa',
                ]),
                SelectFilter::make('payment_status')->label('Pembayaran')->options([
                    'pending' => 'Pending',
                    'paid'    => 'Paid',
                    'failed'  => 'Failed',
                    'expired' => 'Expired',
                ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('ship')
                    ->label('Buat Resi Biteship')
                    ->icon('heroicon-o-truck')
                    ->color('primary')
                    ->visible(fn (Order $record) => $record->payment_status === 'paid'
                        && ! $record->biteshipOrder
                        && filled($record->courier)
                        && filled($record->shipping_service))
                    ->requiresConfirmation()
                    ->modalDescription('Order pengiriman akan dibuat di Biteship dan resi akan diterbitkan otomatis. Lanjutkan?')
                    ->action(function (Order $record): void {
                        try {
                            CreateBiteshipShipment::dispatchSync($record);
                            $record->refresh();

                            $title = $record->tracking_number
                                ? "Resi dibuat: {$record->tracking_number}"
                                : 'Order pengiriman Biteship berhasil dibuat';

                            Notification::make()
                                ->title($title)
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Gagal membuat order pengiriman Biteship')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('label')
                    ->label('Cetak Label')
                    ->icon('heroicon-o-printer')
                    ->visible(fn (Order $record) => $record->biteshipOrder !== null)
                    ->action(function (Order $record) {
                        try {
                            $raw = $record->biteshipOrder->raw_response ?? [];

                            // Package aliziodev/laravel-biteship mengharapkan cash_on_delivery berupa int,
                            // sedangkan API Biteship mengembalikan array ['amount' => ..., 'fee' => ...].
                            $cod = data_get($raw, 'destination.cash_on_delivery');
                            if (is_array($cod)) {
                                data_set($raw, 'destination.cash_on_delivery', (int) ($cod['amount'] ?? 0));
                            }

                            if ($record->tracking_number && ! data_get($raw, 'courier.waybill_id')) {
                                data_set($raw, 'courier.waybill_id', $record->tracking_number);
                            }

                            $label = Biteship::label()->fromRaw($raw);
                            $html = Biteship::label()->render($label);

                            return response()->streamDownload(
                                fn () => print($html),
                                "label-{$record->order_code}.html",
                                ['Content-Type' => 'text/html; charset=UTF-8']
                            );
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Gagal mencetak label')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ]);
        // Bulk delete dihapus: order tidak boleh dihapus massal
        // karena terkait stok dan data pembayaran.
    }
}