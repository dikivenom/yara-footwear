<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BannerBestSeller extends Model
{
    protected $table = 'banner_best_sellers';

    protected $guarded = ['id'];

    public function getImageLeftUrlAttribute(): string
    {
        return $this->resolveUrl($this->image_left);
    }

    public function getImageRightUrlAttribute(): string
    {
        return $this->resolveUrl($this->image_right);
    }

    protected function resolveUrl(?string $path): string
    {
        if (!$path) return '';

        return Str::startsWith($path, ['http://', 'https://'])
            ? $path
            : Storage::url($path);
    }

    public function scopeActive($query)
    {
        return $query->orderBy('sort_order');
    }
}