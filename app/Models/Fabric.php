<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fabric extends Model
{
    public $timestamps = false;

    protected $fillable = ['name_ar', 'name_en'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
