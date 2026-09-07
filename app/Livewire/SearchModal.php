<?php

namespace App\Livewire;

use App\Models\Product;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\On;
use Livewire\Component;

class SearchModal extends Component
{
    public bool   $showModal = false;
    public string $query     = '';

    #[On('open-search-modal')]
    public function open(): void
    {
        $this->showModal = true;
    }

    public function close(): void
    {
        $this->showModal = false;
        $this->query     = '';
    }

    public function updatedQuery(): void
    {
        // Batasi panjang query untuk cegah abuse
        if (strlen($this->query) > 100) {
            $this->query = substr($this->query, 0, 100);
        }
    }

public function getResultsProperty()
{
    $term = trim($this->query);

    if (strlen($term) < 2) {
        return collect();
    }

    $key = 'search.' . (auth()->id() ?? request()->ip());

    if (RateLimiter::tooManyAttempts($key, 30)) {
        return collect();
    }

    RateLimiter::hit($key, 60);

    $escaped = addcslashes($term, '%_\\');

    return Product::query()
        ->where('name', 'ilike', '%' . $escaped . '%') 
        ->with(['productImages:id,product_id,image'])
        ->select('id', 'name', 'slug', 'price', 'thumbnail')
        ->limit(8)
        ->get();
}
    public function render()
    {
        return view('livewire.search-modal', [
            'results' => $this->results,
        ]);
    }
}