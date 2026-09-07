<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    protected $guarded = ['id'];
    protected $casts = [
        'is_sale'        => 'boolean',
        'is_best_seller' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

  public function productImages(): HasMany
{
    return $this->hasMany(ProductImage::class)->orderBy('id');
}


    public function productVariants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function orderDetails(): HasMany
    {
        return $this->hasMany(OrderDetail::class);
    }

    public function setNameAttribute($value)
    {
        $this->attributes['name'] = $value;
        $this->attributes['slug'] = Str::slug($value);
    }

    protected $appends = ['total_stock'];

    

    public function getTotalStockAttribute(): int
    {
        if (array_key_exists('product_variants_sum_stock', $this->attributes)) {
            return (int) $this->attributes['product_variants_sum_stock'];
        }

        return $this->productVariants()->sum('stock');
    }

    protected static function booted(): void
{
    static::deleting(function (Product $product) {
        if ($product->thumbnail) {
            Storage::disk('public')->delete($product->thumbnail);
        }

        foreach ($product->productImages as $image) {
            Storage::disk('public')->delete($image->image);
            $image->delete();
        }

        $product->productVariants()->delete();
    });
}

    public function getFinalPriceAttribute(): int
{
    if ($this->is_sale && $this->sale_price) {
        return (int) $this->sale_price;
    }

    return (int) $this->price;
}

public function getDiscountPercentageAttribute(): int
{
    if (!$this->is_sale || !$this->sale_price || $this->price <= 0) {
        return 0;
    }

    return (int) round((($this->price - $this->sale_price) / $this->price) * 100);
}

 public function getThumbnailUrlAttribute(): string
{
    if ($this->thumbnail) {
        return \Illuminate\Support\Str::startsWith($this->thumbnail, ['http://', 'https://'])
            ? $this->thumbnail
            : \Illuminate\Support\Facades\Storage::url($this->thumbnail);
    }

    if ($this->productImages->isNotEmpty()) {
        return \Illuminate\Support\Facades\Storage::url($this->productImages->first()->image);
    }

    return 'https://picsum.photos/300/600';
}
}
