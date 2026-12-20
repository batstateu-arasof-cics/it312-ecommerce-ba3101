<?php

namespace Tests\Feature\Reviews;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewManagementTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_an_authenticated_customer_can_submit_a_validated_review(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::where('slug', 'tablea-chocolate-200g')->firstOrFail();
        $this->actingAs($customer)
            ->post("/products/{$product->slug}/reviews", ['rating' => 5, 'comment' => 'Excellent quality.'])
            ->assertRedirect()
            ->assertSessionHas('status', 'Your review has been submitted.');

        $this->assertDatabaseHas('reviews', [
            'product_id' => $product->id,
            'user_id' => $customer->id,
            'rating' => 5,
            'comment' => 'Excellent quality.',
        ]);
    }

    public function test_rating_must_be_between_one_and_five(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::where('slug', 'tablea-chocolate-200g')->firstOrFail();
        $this->actingAs($customer)
            ->post("/products/{$product->slug}/reviews", ['rating' => 6, 'comment' => 'Too many stars.'])
            ->assertSessionHasErrors('rating');

        $this->assertDatabaseMissing('reviews', ['product_id' => $product->id, 'user_id' => $customer->id]);
    }
}
