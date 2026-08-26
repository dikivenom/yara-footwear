<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class Banner extends Model
{
       protected $guarded = ['id'];

    public function getImageUrlAttribute(): string
    {
        if (!$this->image) return '';

        if (Str::startsWith($this->image, ['http://', 'https://'])) {
            return $this->image;
        }
        
        return Storage::url($this->image);
    }
}
