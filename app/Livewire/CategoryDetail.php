<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Size;
use Livewire\Component;
use Livewire\WithPagination;

class CategoryDetail extends Component
{
    use WithPagination;

    public Category $category;
    public string $search = '';
    public array $sizeIds = [];
    public string $priceRange = '';
    public string $sortBy = 'latest';
    public bool $showFilter = false;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }
    public function updatingSizeIds(): void
    {
        $this->resetPage();
    }
    public function updatingPriceRange(): void
    {
        $this->resetPage();
    }
    public function updatingSortBy(): void
    {
        $this->resetPage();
    }

    public function setPriceRange(string $value): void
    {
        // Kalau diklik yang sama, reset (toggle off)
        $this->priceRange = $this->priceRange === $value ? '' : $value;
        $this->resetPage();
    }

    public function render()
    {
        $products = $this->category->products()
            ->with(['category:id,name', 'productImages:id,product_id,image'])
            ->when($this->search, fn($q) => $q->where('name', 'like', '%' . $this->search . '%'))
            ->when($this->sizeIds, fn($q) => $q->whereHas(
                'productVariants',
                fn($q) =>
                $q->whereIn('size_id', $this->sizeIds)->where('stock', '>', 0)
            ))
            ->when($this->priceRange === 'under_100', fn($q) => $q->where('price', '<', 100000))
            ->when($this->priceRange === '100_300', fn($q) => $q->whereBetween('price', [100000, 300000]))

            ->when($this->sortBy === 'latest', fn($q) => $q->latest())
            ->when($this->sortBy === 'price_asc', fn($q) => $q->orderBy('price'))
            ->when($this->sortBy === 'price_desc', fn($q) => $q->orderByDesc('price'))
            ->paginate(12);

        return view('livewire.category-detail', [
            'products' => $products,
            'sizes'    => Size::orderBy('size')->get(),
        ])->layout('layouts.app');
    }
}
