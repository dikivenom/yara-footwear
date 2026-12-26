<?php

namespace App\Filament\Resources\Orders\Pages;
use App\Filament\Resources\Orders\Actions\PrintLabelAction;
use App\Filament\Resources\Orders\Actions\DownloadBiteshipLabelAction;
use App\Filament\Resources\Orders\OrderResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DownloadBiteshipLabelAction::make(),
             PrintLabelAction::make(),
            EditAction::make(),
        ];
    }
}
