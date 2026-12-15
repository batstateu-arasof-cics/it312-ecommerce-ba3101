<?php

namespace Tests\Feature\Catalog;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_page_displays_only_active_products_from_selected_category(): void
    {
        $category = Category::create([
            'name' => 'Coffee',
            'slug' => 'coffee',
        ]);
        $otherCategory = Category::create([
            'name' => 'Snacks',
            'slug' => 'snacks',
        ]);

        $activeProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'Kapeng Barako',
            'slug' => 'kapeng-barako',
            'description' => 'Strong Liberica coffee.',
            'price' => 220,
            'stock' => 25,
            'is_active' => true,
        ]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Hidden Coffee',
            'slug' => 'hidden-coffee',
            'description' => 'Inactive coffee.',
            'price' => 180,
            'stock' => 10,
            'is_active' => false,
        ]);
        Product::create([
            'category_id' => $otherCategory->id,
            'name' => 'Dried Mangoes',
            'slug' => 'dried-mangoes',
            'description' => 'Sweet dried mangoes.',
            'price' => 120,
            'stock' => 25,
            'is_active' => true,
        ]);

        $this->get(route('catalog.category', $category))
            ->assertOk()
            ->assertSee('Coffee')
            ->assertSee($activeProduct->name)
            ->assertDontSee('Hidden Coffee')
            ->assertDontSee('Dried Mangoes');
    }

    public function test_category_sidebar_links_are_rendered(): void
    {
        $category = Category::create([
            'name' => 'Coffee',
            'slug' => 'coffee',
        ]);

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee(route('catalog.category', $category), false);

        $this->get(route('catalog.category', $category))
            ->assertOk()
            ->assertSee(route('catalog.category', $category), false);
    }

    public function test_category_page_handles_no_active_products(): void
    {
        $category = Category::create([
            'name' => 'Apparel',
            'slug' => 'apparel',
        ]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Hidden Barong',
            'slug' => 'hidden-barong',
            'description' => 'Inactive apparel.',
            'price' => 1500,
            'stock' => 5,
            'is_active' => false,
        ]);

        $this->get(route('catalog.category', $category))
            ->assertOk()
            ->assertSee('No active products in this category.');
    }
}
