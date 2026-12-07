<?php

namespace Database\Seeders;

use App\Models\Collection;
use Illuminate\Database\Seeder;

class CollectionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Bold Couture's collections. Photos are uploaded from the admin (Collections > Edit).
        $collections = [
            ['name' => 'Satin Range', 'slug' => 'satin-range'],
            ['name' => 'Souvenirs', 'slug' => 'souvenirs'],
            ['name' => 'Shop Crochet', 'slug' => 'shop-crochet'],
            ['name' => 'Yarn & Accessories', 'slug' => 'yarn-accessories'],
        ];

        foreach ($collections as $collection) {
            Collection::create($collection + ['description' => null, 'is_active' => true]);
        }
    }
}
