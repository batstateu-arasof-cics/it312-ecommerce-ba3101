<?php

namespace Tests\Feature\Catalog;

use App\Modules\Catalog\Http\Controllers\ProductController;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class RelatedProductsTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_page_shows_only_active_products_from_its_category_and_excludes_itself(): void
    {
        $coffee = Category::create(['name' => 'Coffee', 'slug' => 'coffee']);
        $snacks = Category::create(['name' => 'Snacks', 'slug' => 'snacks']);
        $current = $this->createProduct($coffee, 'Current Coffee');
        $related = $this->createProduct($coffee, 'Related Coffee');
        $this->createProduct($snacks, 'Other Category Product');
        $this->createProduct($coffee, 'Inactive Coffee', false);

        $response = $this->get(route('catalog.show', $current))
            ->assertOk()
            ->assertSee('Related Products')
            ->assertSee('Related Coffee')
            ->assertSee('₱125.00')
            ->assertSee($related->imageUrl(), false)
            ->assertSee(route('catalog.show', $related), false)
            ->assertDontSee('Other Category Product')
            ->assertDontSee('Inactive Coffee');

        $this->assertStringNotContainsString(
            'href="'.route('catalog.show', $current).'"',
            $response->getContent(),
        );
    }

    public function test_product_page_displays_no_more_than_four_related_products(): void
    {
        $category = Category::create(['name' => 'Coffee', 'slug' => 'coffee']);
        $current = $this->createProduct($category, 'Current Coffee');
        $relatedProducts = [];

        for ($number = 1; $number <= 6; $number++) {
            $relatedProducts[] = $this->createProduct($category, 'Related Coffee '.$number);
        }

        $response = $this->get(route('catalog.show', $current))->assertOk();
        $content = $response->getContent();

        foreach (array_slice($relatedProducts, -4) as $relatedProduct) {
            $response->assertSee($relatedProduct->name)
                ->assertSee(route('catalog.show', $relatedProduct), false);
        }

        foreach (array_slice($relatedProducts, 0, 2) as $notDisplayed) {
            $response->assertDontSee($notDisplayed->name);
        }

        $this->assertSame(4, substr_count($content, 'class="bg-white rounded shadow hover:shadow-md block"'));
        $this->assertStringNotContainsString(
            'href="'.route('catalog.show', $current).'"',
            $content,
        );
    }

    public function test_product_details_work_and_related_section_is_hidden_when_none_are_available(): void
    {
        $category = Category::create(['name' => 'Coffee', 'slug' => 'coffee']);
        $current = $this->createProduct($category, 'Only Coffee');

        $this->get(route('catalog.show', $current))
            ->assertOk()
            ->assertSee('Only Coffee')
            ->assertDontSee('Related Products');
    }

    public function test_product_without_a_category_renders_without_related_products(): void
    {
        $product = new Product([
            'name' => 'Uncategorized Product',
            'price' => 100,
            'stock' => 1,
            'is_active' => true,
        ]);
        $product->setAttribute($product->getKeyName(), 999);

        view()->share('errors', new ViewErrorBag);
        $view = app(ProductController::class)->show($product);
        $this->assertTrue($view->getData()['relatedProducts']->isEmpty());

        $html = $view->render();
        $this->assertStringContainsString('Uncategorized', $html);
        $this->assertStringNotContainsString('Related Products', $html);
    }

    private function createProduct(Category $category, string $name, bool $isActive = true): Product
    {
        return Product::create([
            'category_id' => $category->id,
            'name' => $name,
            'slug' => str($name)->slug(),
            'description' => 'Test product.',
            'price' => 125,
            'stock' => 5,
            'is_active' => $isActive,
        ]);
    }
}
