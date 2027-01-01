<?php

namespace Tests\Feature\Search;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchFiltersTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_category_filter(): void
    {
        $coffee = Category::where('slug', 'coffee')->firstOrFail();

        $this->get(route('search.index', ['category_id' => $coffee->id]))
            ->assertOk()
            ->assertSee('Kapeng Barako 250g')
            ->assertDontSee('Tablea Chocolate 200g');
    }

    public function test_price_range_filter(): void
    {
        $this->get(route('search.index', ['min_price' => 200, 'max_price' => 300]))
            ->assertOk()
            ->assertSee('Kapeng Barako 250g')
            ->assertSee('Benguet Arabica 250g')
            ->assertDontSee('Tablea Chocolate 200g')
            ->assertDontSee('Barong Tagalog Polo');
    }

    public function test_sorting_by_price_and_newest(): void
    {
        $asc = $this->get(route('search.index', ['sort' => 'price_asc']))->viewData('products');
        $desc = $this->get(route('search.index', ['sort' => 'price_desc']))->viewData('products');

        $this->assertEquals(90, $asc->first()->price);
        $this->assertEquals(1500, $desc->first()->price);

        $newest = Product::create([
            'category_id' => Category::first()->id,
            'name' => 'Fresh Limited Roast',
            'slug' => 'fresh-limited-roast',
            'description' => 'Just added.',
            'price' => 999,
            'stock' => 10,
            'is_active' => true,
        ]);
        $newest->forceFill(['created_at' => now()->addDay()])->save();

        $result = $this->get(route('search.index', ['sort' => 'newest']))->viewData('products');
        $this->assertSame($newest->id, $result->first()->id);
    }

    public function test_combined_filters_keep_their_values_and_are_validated(): void
    {
        $coffee = Category::where('slug', 'coffee')->firstOrFail();

        $response = $this->get(route('search.index', [
            'q' => 'coffee',
            'category_id' => $coffee->id,
            'min_price' => 200,
            'max_price' => 300,
            'sort' => 'price_asc',
        ]));

        $response->assertOk()
            ->assertSee('Kapeng Barako 250g')
            ->assertDontSee('Sagada Coffee 500g')
            ->assertSee('name="q" value="coffee"', false)
            ->assertSee('value="'.$coffee->id.'" selected', false)
            ->assertSee('name="min_price" value="200"', false)
            ->assertSee('name="max_price" value="300"', false)
            ->assertSee('value="price_asc" selected', false);

        $this->get(route('search.index', ['min_price' => 'abc']))->assertSessionHasErrors('min_price');
        $this->get(route('search.index', ['sort' => 'invalid']))->assertSessionHasErrors('sort');
        $this->get(route('search.index', ['category_id' => 99999]))->assertSessionHasErrors('category_id');
    }

    public function test_rating_filter(): void
    {
        $this->get(route('search.index', ['min_rating' => 4]))
            ->assertOk()
            ->assertSee('Kapeng Barako 250g')
            ->assertSee('Benguet Arabica 250g')
            ->assertDontSee('Sagada Coffee 500g');
    }
}
