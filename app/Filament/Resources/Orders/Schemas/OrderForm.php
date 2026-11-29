<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Pesanan')
                ->columns(2)
                ->schema([
                    TextInput::make('order_code')->label('Kode Order')->disabled(),

                    Select::make('status')
                        ->label('Status Pesanan')
                        ->options([
                            Order::STATUS_PENDING   => 'Menunggu Pembayaran',
                            Order::STATUS_PAID      => 'Dibayar',
                            Order::STATUS_PROCESSING => 'Diproses',
                            Order::STATUS_SHIPPED    => 'Dikirim',
                            Order::STATUS_COMPLETED  => 'Selesai',
                            Order::STATUS_CANCELLED => 'Dibatalkan',
                            Order::STATUS_EXPIRED   => 'Kedaluwarsa',
                        ])
                        ->native(false)
                        ->required(),

                    TextInput::make('payment_status')->label('Status Pembayaran')->disabled(),
                    TextInput::make('payment_type')->label('Metode Pembayaran')->disabled(),
                    TextInput::make('courier')->label('Kurir')->disabled(),
                    TextInput::make('shipping_service')->label('Layanan')->disabled(),
                    TextInput::make('tracking_number')
                        ->label('Nomor Resi')
                        ->maxLength(100)
                        ->required(fn ($get) => $get('status') === Order::STATUS_SHIPPED)
                        ->helperText('Wajib diisi sebelum status diubah ke "Dikirim".'),
             DateTimePicker::make('paid_at')
    ->label('Dibayar Pada')
    ->native(false)
    ->displayFormat('d F Y, H:i')
    ->timezone('Asia/Jakarta')
    ->seconds(false)
    ->suffix('WIB')
    ->disabled(),

DateTimePicker::make('expires_at')
    ->label('Batas Pembayaran')
    ->native(false)
    ->displayFormat('d F Y, H:i')
    ->timezone('Asia/Jakarta')
    ->seconds(false)
    ->suffix('WIB')
    ->disabled(),
                ]),
                

            Section::make('Penerima')
                ->columns(2)
                ->schema([
                    TextInput::make('name')->label('Nama')->disabled(),
                    TextInput::make('phone')->label('Telepon')->disabled(),
                    TextInput::make('email')->label('Email')->disabled(),
                    TextInput::make('city')->label('Kota')->disabled(),
                    TextInput::make('post_code')->label('Kode Pos')->disabled(),
                    Textarea::make('address')->label('Alamat')->disabled()->columnSpanFull(),
                ]),

            Section::make('Rincian Harga')
                ->columns(2)
                ->schema([
                    TextInput::make('subtotal')->prefix('Rp')->numeric()->disabled(),
                    TextInput::make('delivery_fee')->label('Ongkir')->prefix('Rp')->numeric()->disabled(),
                    TextInput::make('discount')->label('Diskon')->prefix('Rp')->numeric()->disabled(),
                    TextInput::make('grand_total')->label('Total Tagihan')->prefix('Rp')->numeric()->disabled(),
                ]),
        ]);
    }
}