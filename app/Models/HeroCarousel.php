<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HeroCarousel extends Model
{
     protected $fillable = ['image', 'sort_order', 'link', 'is_sale'];

     protected $casts = [
          'is_sale' => 'boolean',
     ];
}
