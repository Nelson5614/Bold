<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory;

    /**
     * Every product gets a random public code for its storefront URL
     * (/products/k7m2x9qf4a), so database ids are never exposed.
     */
    protected static function booted(): void
    {
        static::creating(function (Product $product) {
            $product->public_id ??= static::generatePublicId();
        });
    }

    public static function generatePublicId(): string
    {
        do {
            $code = Str::lower(Str::random(10));
        } while (static::where('public_id', $code)->exists());

        return $code;
    }

    protected $fillable = [
        'title',
        'slug',
        'description',
        'price',
        'quantity',
        'is_published',
        'instock',
        'create_by',
        'updated_by',
        'deleted_by',
        'brand_id',
        'collection_id',
    ];

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function product_images()
    {
        return $this->hasMany(ProductImage::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function collection()
    {
        return $this->belongsTo(Collection::class);
    }

    public function colours()
    {
        return $this->hasMany(ProductColour::class)->orderBy('sort')->orderBy('id');
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    /**
     * Products with colours and/or sizes must be bought as a specific variation.
     */
    public function hasVariations(): bool
    {
        return $this->variants()->exists();
    }
}
