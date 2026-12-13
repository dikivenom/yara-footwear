<?php

namespace App\Filament\Resources\Orders\Actions;

use App\Models\Order;
use Filament\Actions\Action;
use Illuminate\Support\Facades\URL;

/**
 * Tombol "Label Toko": membuka label toko di tab baru.
 * Dipakai di tabel pesanan dan di header halaman detail pesanan.
 */
class PrintLabelAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'printLabel';
    }

    protected function setUp(): void
    {
        parent::setUp();

     $this->label(config('biteship.label_api') ? 'Label Toko' : 'Cetak Resi')
            ->icon('heroicon-o-printer')
            ->color('gray')
            ->visible(fn (Order $record): bool => $record->biteshipOrder !== null
    && filled($record->tracking_number))    
            ->url(fn (Order $record): string => URL::temporarySignedRoute(
                'orders.label',
                now()->addHour(),
                ['order' => $record->order_code],
            ))
            ->openUrlInNewTab();
    }
}