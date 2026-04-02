<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_can_be_created(): void
    {
        $category = Category::factory()->create([
            'name' => '전자제품',
            'slug' => 'electronics',
        ]);

        $this->assertDatabaseHas('categories', [
            'name' => '전자제품',
            'slug' => 'electronics',
        ]);
        $this->assertTrue($category->is_active);
    }

    public function test_active_scope_filters_inactive(): void
    {
        Category::factory()->create(['is_active' => true]);
        Category::factory()->create(['is_active' => false]);

        $activeCategories = Category::active()->get();

        $this->assertCount(1, $activeCategories);
    }
}
