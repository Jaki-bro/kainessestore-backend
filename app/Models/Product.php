<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        /**
        * fillable
        *
        * @var array
        */

        'category_id',
        'name',
        'description',
        'price',
        'stock',
        'image',
    ];

    /**
     * Get the full image URL
     */
    public function getImageUrlAttribute()
    {
        return $this->image ? url('storage/' . $this->image) : null;
    }

    public function Category()
    {
        return $this->belongsTo(Category::class);
    }
}