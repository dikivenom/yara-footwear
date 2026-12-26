<?php

namespace App\Filament\Resources\Orders\Actions;

use App\Models\Order;
use Filament\Actions\Action;
use Illuminate\Support\Facades\URL;

class DownloadBiteshipLabelAction extends Action
{
	public static function getDefaultName(): ?string
	{
		return 'downloadBiteshipLabel';
	}

	protected function setUp(): void
	{
		parent::setUp();

		$this->label('Cetak Resi')
			->icon('heroicon-o-printer')
			->color('primary')
		->visible(fn (Order $record): bool => config('biteship.label_api')
    && $record->biteshipOrder !== null
    && filled($record->tracking_number))
			->url(fn (Order $record): string => URL::temporarySignedRoute(
				'orders.shipping-label',
				now()->addHour(),
				['order' => $record->order_code],
			))
			->openUrlInNewTab();
	}
}
