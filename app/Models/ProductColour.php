<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A colour a product comes in, with its own photo (e.g. Satin Pyjama Set in Lilac).
 */
class ProductColour extends Model
{
    protected $fillable = [
        'product_id',
        'name',
        'image',
        'sort',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }
}
