<?php

namespace App\Livewire;

use App\Models\HeroCarousel;
use App\Models\Product;
use Livewire\Component;

class Sale extends Component
{
    public function render()
    {
        $products = Product::where('is_sale', true)
            ->withSum('productVariants', 'stock')
            ->latest()
            ->get();

        $banners = HeroCarousel::where('is_sale', true)
            ->orderBy('sort_order')
            ->get();

        return view('livewire.sale', compact('products', 'banners'))
            ->layout('layouts.app');
    }
}
