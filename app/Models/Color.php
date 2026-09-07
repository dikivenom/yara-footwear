<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Color extends Model
{
    protected $guarded = ['id'];


    public function productVariant () : HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

        public function productImage () : HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }
}
