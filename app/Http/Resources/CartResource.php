<?php

namespace App\Http\Resources;

use App\Helpers\Cart;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // The resource is Cart::lines(); only the count and total are needed by every page
        return [
            'count' => Cart::getCount(),
            'total' => Cart::total($this->resource),
        ];

    }
}
