<?php

namespace App\Filament\Resources\Payments\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class PaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('order_id')
                    ->relationship('order', 'name')
                    ->required(),
                TextInput::make('method')
                    ->default(null),
                TextInput::make('status')
                    ->required()
                    ->default('pending'),
                TextInput::make('transaction_id')
                    ->default(null),
                TextInput::make('payment_type')
                    ->default(null),
                Textarea::make('payload')
                    ->default(null)
                    ->columnSpanFull(),
                DateTimePicker::make('paid_at'),
                TextInput::make('midtrans_order_id')
                    ->default(null),
                TextInput::make('midtrans_transaction_id')
                    ->default(null),
                TextInput::make('fraud_status')
                    ->default(null),
                TextInput::make('transaction_status')
                    ->default(null),
            ]);
    }
}
