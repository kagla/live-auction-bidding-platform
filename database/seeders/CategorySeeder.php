<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => '전자제품', 'slug' => 'electronics', 'sort_order' => 1],
            ['name' => '패션', 'slug' => 'fashion', 'sort_order' => 2],
            ['name' => '가구/인테리어', 'slug' => 'furniture-interior', 'sort_order' => 3],
            ['name' => '스포츠/레저', 'slug' => 'sports-leisure', 'sort_order' => 4],
            ['name' => '도서/음반', 'slug' => 'books-music', 'sort_order' => 5],
            ['name' => '기타', 'slug' => 'others', 'sort_order' => 6],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }
    }
}
