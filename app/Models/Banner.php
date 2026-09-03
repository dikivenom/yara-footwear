<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Banner extends Model
{
    protected $guarded = ['id'];

    public function getImageMobileUrlAttribute(): string
    {
        return $this->resolveUrl($this->image_mobile);
    }

    public function getImageDesktopUrlAttribute(): string
    {
        return $this->resolveUrl($this->image_desktop);
    }

    protected function resolveUrl(?string $path): string
    {
        if (!$path) return '';

        return Str::startsWith($path, ['http://', 'https://'])
            ? $path
            : Storage::url($path);
    }

    public function scopeHomepage($query)
    {
        return $query->orderBy('sort_order');
    }
}