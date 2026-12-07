<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Collection;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Catalogue and prices (Maloti) from boldcouture.co.ls. Stock levels are placeholders.
        // Listed oldest first: the last six are the home page "New Arrivals".
        $products = [
            [
                'title' => 'Crochet Summer Top',
                'description' => 'Handcrafted crochet top perfect for summer.',
                'price' => 150,
                'collection' => 'shop-crochet',
                'images' => ['crochet', 'crochet2', 'crochet3', 'crochet4', 'crochet5'],
            ],
            [
                'title' => 'Branded Beanies',
                'description' => 'Bold Couture branded beanies, available in different colors.',
                'price' => 100,
                'collection' => 'shop-crochet',
                'images' => ['hats5', 'hat4', 'hat3', 'hats6', 'hat1'],
            ],
            [
                'title' => 'Seshoeshoe Accessories Bag',
                'description' => 'Elegant seshoeshoe accessory bag, stylish and versatile for any occasion.',
                'price' => 120,
                'collection' => 'souvenirs',
                'images' => ['access1', 'access2', 'access3', 'access4'],
            ],
            [
                'title' => 'Satin Drawstring Bag',
                'description' => 'Soft satin drawstring bag for your bonnet, jewellery and everyday essentials.',
                'price' => 60,
                'collection' => 'satin-range',
                'images' => ['string'],
            ],
            [
                'title' => 'Seshoeshoe Tote Bag',
                'description' => 'Premium seshoeshoe tote bag with luxurious details and distinctive style.',
                'price' => 180,
                'collection' => 'souvenirs',
                'images' => ['access5', 'access6', 'access7'],
            ],
            [
                'title' => 'Double Layered Satin Bonnet',
                'description' => 'Elegant double layered satin bonnet with delicate lace trim detailing.',
                'price' => 130,
                'collection' => 'satin-range',
                'images' => ['bonnet1', 'bonnet2', 'bonnet3', 'bonnet4', 'bonnet5', 'bonnet6', 'bonnets2'],
            ],
            [
                'title' => 'Luxurious Satin Robe (Hers)',
                'description' => 'Elegant satin robe with delicate lace trim detailing.',
                'price' => 450,
                'collection' => 'satin-range',
                'images' => ['robe1', 'robes'],
            ],
            [
                'title' => 'Handmade Crochet Bucket Hat',
                'description' => 'One-of-a-kind crochet bucket hat, handmade in Maseru.',
                'price' => 150,
                'collection' => 'shop-crochet',
                'images' => ['crochet1'],
            ],
            [
                'title' => 'Luxurious Satin Robe (His/Hers)',
                'description' => 'Elegant satin robe with delicate lace trim detailing, available for him and her.',
                'price' => 450,
                'collection' => 'satin-range',
                'images' => ['robe2', 'robes'],
            ],
        ];

        $brandId = Brand::where('slug', 'bold-couture')->value('id');
        $collectionIds = Collection::pluck('id', 'slug');

        foreach ($products as $index => $data) {
            $product = new Product([
                'title' => $data['title'],
                'slug' => Str::slug($data['title']),
                'description' => $data['description'],
                'price' => $data['price'],
                'quantity' => 10,
                'is_published' => 1,
                'instock' => 10,
                'brand_id' => $brandId,
                'collection_id' => $collectionIds[$data['collection']],
            ]);
            // Stagger timestamps so "latest" ordering is deterministic
            $product->created_at = now()->subMinutes(count($products) - $index);
            $product->save();

            foreach ($data['images'] as $image) {
                $product->product_images()->create(['image' => "product_images/bc-{$image}.jpg"]);
            }
        }

        // The satin pyjama set from the home page hero: one product in 7 colours and 4 sizes.
        // Stock per colour + size is a placeholder; set the real numbers in Admin > Products > Colours & sizes.
        $pyjamas = Product::create([
            'title' => 'Satin Pyjama Set',
            'slug' => 'satin-pyjama-set',
            'description' => 'Satin pyjama set: shirt and matching trousers.',
            'price' => 600,
            'quantity' => 0,
            'is_published' => 1,
            'instock' => 1,
            'brand_id' => $brandId,
            'collection_id' => $collectionIds['satin-range'],
        ]);
        $pyjamas->product_images()->create(['image' => 'product_images/bc-pyjamas-hot-pink.webp']);

        $colours = [
            'hot-pink' => 'Hot Pink',
            'black-piped' => 'Black with White Piping',
            'lilac' => 'Lilac',
            'navy' => 'Navy',
            'blush-pink' => 'Blush Pink',
            'white' => 'White',
            'black' => 'Black',
        ];
        $sort = 0;
        foreach ($colours as $slug => $name) {
            $colour = $pyjamas->colours()->create([
                'name' => $name,
                'image' => "product_images/bc-pyjamas-{$slug}.webp",
                'sort' => $sort++,
            ]);
            foreach (['S', 'M', 'L', 'XL'] as $size) {
                $pyjamas->variants()->create(['product_colour_id' => $colour->id, 'size' => $size, 'quantity' => 5]);
            }
        }
        $pyjamas->update(['quantity' => $pyjamas->variants()->sum('quantity')]);
    }
}
