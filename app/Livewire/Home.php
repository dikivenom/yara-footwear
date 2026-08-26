<?php

namespace App\Livewire;

use App\Models\Banner;
use App\Models\Category;
use App\Models\HeroCarousel;
use App\Models\Product;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Home extends Component
{
    public function render()
    {
        $heroCarousels = HeroCarousel::orderBy('sort_order')
            ->get();
            
         $bestSellerBanner = Banner::where('location', 'best_seller')
        ->where('is_active', true)
        ->orderBy('sort_order')
        ->first();

        $bestSellers = Product::where('is_best_seller', true)
            ->with([
                'category:id,name',
                'productImages:id,product_id,image',
            ])
            ->withSum('productVariants', 'stock')
            ->latest()
            ->get();

        $products = Product::query()
            ->with('productImages:id,product_id,image')
            ->latest()
            ->take(12)
            ->get();

        $categories = Category::all();

        return view('livewire.home')
            ->with([
                'heroCarousels' => $heroCarousels,
                'bestSellers'   => $bestSellers,
                'bestSellerBanner' => $bestSellerBanner,
                'products'      => $products,
                'categories'    => $categories,
            ]);
    }
}
