<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Category extends Model
{
    protected $guarded = ['id'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function setNameAttribute($value)
    {
        $this->attributes['name'] = $value;
        $this->attributes['slug'] = Str::slug($value);
    }

    public function getIconUrlAttribute(): string
    {
        if (!$this->icon) {
            return 'https://picsum.photos/400/400';
        }

        if (\Illuminate\Support\Str::startsWith($this->icon, ['http://', 'https://'])) {
            return $this->icon;
        }

        return \Illuminate\Support\Facades\Storage::url($this->icon);
    }
}
