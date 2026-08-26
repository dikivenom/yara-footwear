<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Products\Schemas\ProductForm;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $extra = ProductForm::fillFromRecord($this->getRecord());
        return array_merge($data, $extra);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Hapus virtual fields checkbox saja, variants sudah dihandle Filament
        unset($data['colors'], $data['sizes']);
        return $data;
    }
}