<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One buyable combination of a product: colour and/or size, with its own stock.
 */
class ProductVariant extends Model
{
    protected $fillable = [
        'product_id',
        'product_colour_id',
        'size',
        'quantity',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function colour()
    {
        return $this->belongsTo(ProductColour::class, 'product_colour_id');
    }

    /**
     * Human label for bag and order lines, e.g. "Lilac / M".
     */
    public function label(): string
    {
        return collect([$this->colour?->name, $this->size])->filter()->implode(' / ');
    }
}
