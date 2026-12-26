<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Filament\Resources\Orders\Actions\DownloadBiteshipLabelAction;
use App\Jobs\CreateBiteshipShipment;
use App\Models\Order;
use App\Services\OrderCancellationService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // Hindari query berulang per baris untuk pengecekan order Biteship.
            ->modifyQueryUsing(fn (Builder $query) => $query->with('biteshipOrder'))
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
                        Order::STATUS_PENDING                          => 'warning',
                        Order::STATUS_PAID, Order::STATUS_PROCESSING   => 'info',
                        Order::STATUS_SHIPPED                          => 'primary',
                        Order::STATUS_COMPLETED                        => 'success',
                        Order::STATUS_CANCELLED, Order::STATUS_EXPIRED => 'danger',
                        default                                        => 'gray',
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

                TextColumn::make('refund_status')
                    ->label('Status Refund')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'pending'    => 'Perlu Refund',
                        'processing' => 'Refund Diproses',
                        'refunded'   => 'Sudah Refund',
                        default      => '-',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'pending'    => 'warning',
                        'processing' => 'info',
                        'refunded'   => 'success',
                        default      => 'gray',
                    })
                    ->toggleable(),

             TextColumn::make('payment_type')
    ->label('Metode')
    ->formatStateUsing(fn (?string $state) => match ($state) {
        'echannel'      => 'Mandiri Bill (VA)',
        'bank_transfer' => 'Virtual Account',
        'qris'          => 'QRIS',
        'gopay'         => 'GoPay',
        'shopeepay'     => 'ShopeePay',
        'credit_card'   => 'Kartu Kredit',
        'akulaku'       => 'Akulaku',
        'cstore'        => 'Minimarket',
        null            => '-',
        default         => strtoupper($state),
    })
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
                SelectFilter::make('refund_status')->label('Status Refund')->options([
                    'pending'    => 'Perlu Refund Manual',
                    'processing' => 'Refund Diproses',
                    'refunded'   => 'Sudah Refund',
                ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('ship')
                    ->label('Buat Resi Biteship')
                    ->icon('heroicon-o-truck')
                    ->color('primary')
                    ->visible(fn (Order $record): bool => $record->payment_status === 'paid'
                        && ! in_array($record->status, [
                            Order::STATUS_CANCELLED,
                            Order::STATUS_EXPIRED,
                            Order::STATUS_COMPLETED,
                        ], true)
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

                DownloadBiteshipLabelAction::make(),

                Action::make('cancelOrder')
                    ->label(fn (Order $record): string => $record->payment_status === 'paid'
                        ? 'Batalkan & Refund'
                        : 'Batalkan Pesanan')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Order $record): bool => $record->canBeCancelledByAdmin())
                    ->modalHeading(fn (Order $record): string => $record->payment_status === 'paid'
                        ? "Batalkan & Refund Pesanan {$record->order_code}"
                        : "Batalkan Pesanan {$record->order_code}")
                    ->modalDescription(fn (Order $record): string => $record->payment_status === 'paid'
                        ? 'Pesanan sudah lunas. Sistem akan membatalkan pengiriman Biteship (jika belum di-pickup) dan memproses pengembalian dana via Midtrans Refund API atau menandai Perlu Refund manual.'
                        : 'Pesanan belum dibayar. Sistem akan membatalkan transaksi pending di Midtrans dan mengembalikan stok produk.')
                    ->schema([
                        Select::make('reason_preset')
                            ->label('Alasan Pembatalan')
                            ->options([
                                'out_of_stock'     => 'Stok produk fisik habis (kesalahan input stok)',
                                'customer_request' => 'Permintaan pembatalan dari pelanggan',
                                'unreachable_area' => 'Alamat pengiriman di luar jangkauan kurir',
                                'other'            => 'Alasan lainnya',
                            ])
                            ->default('out_of_stock')
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn ($state, $set) => $set('restore_stock', $state !== 'out_of_stock')),

                        Select::make('biteship_reason_code')
                            ->label('Kode Alasan Biteship')
                            ->helperText('Dikirim ke Biteship saat membatalkan pengiriman. Pilih "Alasan lain" kalau tidak ada yang cocok.')
                            ->options(OrderCancellationService::BITESHIP_CANCEL_REASONS)
                            ->default('others')
                            ->required()
                            ->visible(fn (Order $record): bool => (bool) $record->biteshipOrder?->biteship_order_id),

                        Textarea::make('custom_reason')
                            ->label('Detail Alasan Pembatalan')
                            ->rows(2)
                            ->visible(fn ($get): bool => $get('reason_preset') === 'other')
                            ->required(fn ($get): bool => $get('reason_preset') === 'other'),

                        Toggle::make('restore_stock')
                            ->label('Kembalikan stok ke varian produk')
                            ->helperText('Biarkan NONAKTIF jika pembatalan karena stok fisik habis agar stok fiktif tidak muncul lagi di etalase.')
                            ->default(false),

                        Toggle::make('attempt_midtrans_refund')
                            ->label('Coba auto-refund via Midtrans API')
                            ->helperText('Jika metode pembayaran pelanggan tidak mendukung auto-refund (mis. Virtual Account), status otomatis ditandai Perlu Refund untuk transfer manual.')
                            ->visible(fn (Order $record): bool => $record->payment_status === 'paid')
                            ->default(true),
                    ])
                    ->action(function (Order $record, array $data): void {
                        $reasonMap = [
                            'out_of_stock'     => 'Stok produk fisik habis (kesalahan input stok)',
                            'customer_request' => 'Permintaan pembatalan dari pelanggan sebelum pickup',
                            'unreachable_area' => 'Alamat pengiriman di luar jangkauan kurir',
                        ];

                        $reason = $data['reason_preset'] === 'other'
                            ? trim((string) ($data['custom_reason'] ?? 'Dibatalkan oleh admin'))
                            : ($reasonMap[$data['reason_preset']] ?? 'Dibatalkan oleh admin');

                        try {
                            app(OrderCancellationService::class)->cancelByAdmin(
                                order: $record,
                                reason: $reason,
                                restoreStock: (bool) ($data['restore_stock'] ?? false),
                                attemptMidtransRefund: (bool) ($data['attempt_midtrans_refund'] ?? true),
                                biteshipReasonCode: (string) ($data['biteship_reason_code'] ?? 'others'),
                            );

                            $record->refresh();

                            $body = match ($record->refund_status) {
                                'refunded' => 'Dana pelanggan berhasil di-refund otomatis via Midtrans.',
                                'pending'    => 'Status refund ditandai Perlu Refund. Segera transfer manual ke rekening pelanggan lalu klik Tandai Sudah Refund.',
                                'processing' => 'Refund sedang diproses Midtrans. Status berubah otomatis menjadi Sudah Refund setelah dikonfirmasi.',
                                default    => 'Pesanan belum dibayar sehingga tidak memerlukan proses refund.',
                            };

                            Notification::make()
                                ->title("Pesanan {$record->order_code} berhasil dibatalkan")
                                ->body($body)
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Gagal membatalkan pesanan')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                Action::make('markRefunded')
                    ->label('Tandai Sudah Refund')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (Order $record): bool => $record->status === Order::STATUS_CANCELLED
                        && $record->refund_status === 'pending')
                    ->requiresConfirmation()
                    ->modalHeading(fn (Order $record): string => "Konfirmasi Refund {$record->order_code}")
                    ->modalDescription('Pastikan dana pengembalian sudah ditransfer ke rekening/e-wallet pelanggan sebelum menandai selesai.')
                    ->schema([
                        Textarea::make('refund_note')
                            ->label('Catatan / Nomor Referensi Transfer (Opsional)')
                            ->placeholder('Contoh: Transfer BCA ke 1234567890 a.n. Budi - Ref #987654')
                            ->rows(2),
                    ])
                    ->action(function (Order $record, array $data): void {
                        try {
                            app(OrderCancellationService::class)->markAsRefunded(
                                order: $record,
                                refundNote: $data['refund_note'] ?? null,
                            );

                            Notification::make()
                                ->title("Refund untuk {$record->order_code} ditandai selesai")
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Gagal memperbarui status refund')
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