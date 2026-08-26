<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Illuminate\Support\Arr;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    private array $imagesToCreate = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->imagesToCreate = $data['product_images'] ?? [];
        unset($data['colors'], $data['sizes'], $data['generated_variants'], $data['product_images']);
        return $data;
    }

    protected function afterCreate(): void
    {
        $product = $this->getRecord();

        foreach ($this->getVariantsFromRawState() as $variant) {
            $product->productVariants()->create([
                'color_id' => $variant['color_id'],
                'size_id' => $variant['size_id'],
                'stock' => $variant['stock'],
            ]);
        }

        foreach ($this->imagesToCreate as $imageData) {
            if (is_array($imageData) && !empty($imageData['image'])) {
                $product->productImages()->create(['image' => $imageData['image']]);
            }
        }
    }

    protected function getVariantsFromRawState(): array
    {
        return collect($this->form->getRawState()['generated_variants'] ?? [])
            ->map(fn(array $variant) => Arr::only($variant, ['color_id', 'size_id', 'stock']))
            ->filter(fn(array $variant) => filled($variant['color_id'] ?? null) && filled($variant['size_id'] ?? null))
            ->values()
            ->all();
    }
}
