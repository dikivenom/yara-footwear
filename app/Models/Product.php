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
        return $this->hasMany(ProductImage::class);
    }

    public function productColorImages()
    {
        return $this->hasMany(ProductColorImage::class);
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

            foreach ($product->productColorImages as $colorImage) {
                Storage::disk('public')->delete($colorImage->image);
                $colorImage->delete();
            }

            $product->productVariants()->delete();
        });
    }

    public function getThumbnailUrlAttribute(): string
    {
        if (!$this->thumbnail) {
            return 'https://picsum.photos/300/600';
        }

        if (\Illuminate\Support\Str::startsWith($this->thumbnail, ['http://', 'https://'])) {
            return $this->thumbnail;
        }

        return \Illuminate\Support\Facades\Storage::url($this->thumbnail);
    }
}
