<?php

namespace App\Filament\Resources\Payments\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class PaymentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('order.name')
                    ->label('Order'),
                TextEntry::make('method')
                    ->placeholder('-'),
                TextEntry::make('status'),
                TextEntry::make('transaction_id')
                    ->placeholder('-'),
                TextEntry::make('payment_type')
                    ->placeholder('-'),
                TextEntry::make('payload')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('paid_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('midtrans_order_id')
                    ->placeholder('-'),
                TextEntry::make('midtrans_transaction_id')
                    ->placeholder('-'),
                TextEntry::make('fraud_status')
                    ->placeholder('-'),
                TextEntry::make('transaction_status')
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
