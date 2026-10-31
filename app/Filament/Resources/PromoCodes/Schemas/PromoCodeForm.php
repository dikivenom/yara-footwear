<?php

namespace App\Filament\Resources\PromoCodes\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PromoCodeForm
{
    protected static array $onwheelBlock = [
        'onwheel' => 'event.preventDefault()',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Dasar')
                ->description('Kode yang akan dimasukkan pelanggan saat checkout.')
                ->schema([
                    TextInput::make('code')
                        ->label('Kode Promo')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(50)
                        ->extraInputAttributes(['style' => 'text-transform: uppercase;'])
                        ->helperText('Contoh: HEMAT50, GRATISONGKIR.'),
                ]),

            Section::make('Jenis Voucher')
                ->description('Pilih satu jenis potongan. Satu voucher hanya bisa memberi SATU jenis manfaat: potongan harga produk ATAU gratis/potongan ongkos kirim.')
                ->schema([
                    Radio::make('discount_target')
                        ->label('Voucher ini memberi potongan untuk')
                        ->options([
                            'product' => 'Harga Produk',
                            'shipping' => 'Ongkos Kirim',
                        ])
                        ->descriptions([
                            'product' => 'Mengurangi total harga barang yang dibeli.',
                            'shipping' => 'Mengurangi atau menggratiskan biaya pengiriman.',
                        ])
                        ->required()
                        ->live()
                        ->inline()
                        ->columnSpanFull(),
                ]),

            // ─── DISKON PRODUK ──────────────────────────────
            Section::make('Detail Diskon Produk')
                ->visible(fn($get) => $get('discount_target') === 'product')
                ->schema([
                    Select::make('product_discount_type')
                        ->label('Jenis Potongan')
                        ->options([
                            'fixed' => 'Potongan Tetap (Rp)',
                            'percentage' => 'Potongan Persentase (%)',
                        ])
                        ->native(false)
                        ->live()
                        ->required(fn($get) => $get('discount_target') === 'product'),

                    TextInput::make('product_discount_value')->label('Nilai Potongan')->numeric()->minValue(0)->required(fn($get) => $get('discount_target') === 'product')->suffix(fn($get) => $get('product_discount_type') === 'percentage' ? '%' : 'Rp')->extraInputAttributes(self::$onwheelBlock),
                ])
                ->columns(2),

            // ─── DISKON ONGKIR ──────────────────────────────
            Section::make('Detail Diskon Ongkir')
                ->visible(fn($get) => $get('discount_target') === 'shipping')
                ->schema([
                    Select::make('shipping_discount_type')
                        ->label('Jenis Potongan')
                        ->options([
                            'free' => 'Gratis Ongkir (100%)',
                            'percentage' => 'Potongan Persentase (%)',
                            'fixed' => 'Potongan Tetap (Rp)',
                        ])
                        ->native(false)
                        ->live()
                        ->required(fn($get) => $get('discount_target') === 'shipping'),

                    TextInput::make('shipping_discount_value')->label('Nilai Potongan')->numeric()->minValue(0)->visible(fn($get) => in_array($get('shipping_discount_type'), ['percentage', 'fixed']))->required(fn($get) => in_array($get('shipping_discount_type'), ['percentage', 'fixed']))->suffix(fn($get) => $get('shipping_discount_type') === 'percentage' ? '%' : 'Rp')->extraInputAttributes(self::$onwheelBlock)->helperText('Tidak perlu diisi kalau memilih "Gratis Ongkir" — otomatis 100%.'),

                    TextInput::make('max_shipping_discount')->label('Maksimal Subsidi Ongkir')->numeric()->minValue(0)->default(null)->prefix('Rp')->extraInputAttributes(self::$onwheelBlock)->visible(fn($get) => in_array($get('shipping_discount_type'), ['free', 'percentage']))->helperText('Batas maksimal ongkir yang ditanggung toko. Kalau ongkir aktual lebih mahal dari ini, sisanya tetap ditagih ke pelanggan. Kosongkan jika tidak ingin dibatasi (berisiko menanggung ongkir berapa pun).'),
                ])
                ->columns(2),

            Section::make('Syarat & Batasan')
                ->schema([TextInput::make('min_order')->label('Minimal Belanja')->required()->numeric()->minValue(0)->default(0)->prefix('Rp')->extraInputAttributes(self::$onwheelBlock)->helperText('Subtotal minimum agar voucher bisa dipakai. Isi 0 jika tidak ada batas.'), TextInput::make('max_usage')->label('Batas Total Pemakaian')->numeric()->minValue(1)->default(null)->extraInputAttributes(self::$onwheelBlock)->helperText('Total pemakaian oleh SELURUH pelanggan. Kosongkan jika tidak dibatasi.'), TextInput::make('used_count')->label('Jumlah Sudah Dipakai')->numeric()->default(0)->disabled()->dehydrated(fn(string $operation) => $operation === 'create')->extraInputAttributes(self::$onwheelBlock)->helperText('Otomatis bertambah setiap voucher berhasil dipakai.')])
                ->columns(3),

            Section::make('Periode Berlaku')
                ->schema([DateTimePicker::make('start_date')->label('Mulai Berlaku')->native(false)->displayFormat('d/m/Y H:i')->seconds(false)->helperText('Kosongkan jika langsung aktif.'), DateTimePicker::make('end_date')->label('Berakhir Pada')->native(false)->displayFormat('d/m/Y H:i')->seconds(false)->after('start_date')->helperText('Kosongkan jika tidak ada kedaluwarsa.')])
                ->columns(2),
        ]);
    }
}
