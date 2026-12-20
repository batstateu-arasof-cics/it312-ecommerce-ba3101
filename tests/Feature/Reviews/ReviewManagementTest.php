<?php

namespace Tests\Feature\Reviews;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Reviews\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewManagementTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_a_purchaser_can_submit_a_validated_review(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::where('slug', 'tablea-chocolate-200g')->firstOrFail();
        $this->recordPurchase($customer, $product);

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

    public function test_a_customer_who_did_not_buy_the_product_cannot_review_it(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::where('slug', 'tablea-chocolate-200g')->firstOrFail();

        $this->actingAs($customer)
            ->post("/products/{$product->slug}/reviews", ['rating' => 4, 'comment' => 'Good.'])
            ->assertForbidden();

        $this->assertDatabaseMissing('reviews', ['product_id' => $product->id, 'user_id' => $customer->id]);
    }

    public function test_rating_must_be_between_one_and_five(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::where('slug', 'tablea-chocolate-200g')->firstOrFail();
        $this->recordPurchase($customer, $product);

        $this->actingAs($customer)
            ->post("/products/{$product->slug}/reviews", ['rating' => 6, 'comment' => 'Too many stars.'])
            ->assertSessionHasErrors('rating');

        $this->assertDatabaseMissing('reviews', ['product_id' => $product->id, 'user_id' => $customer->id]);
    }

    public function test_a_customer_cannot_submit_a_second_review_for_the_same_product(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::where('slug', 'tablea-chocolate-200g')->firstOrFail();
        $this->recordPurchase($customer, $product);

        $this->actingAs($customer)
            ->post("/products/{$product->slug}/reviews", ['rating' => 4, 'comment' => 'First review.'])
            ->assertRedirect();

        $this->post("/products/{$product->slug}/reviews", ['rating' => 5, 'comment' => 'Second review.'])
            ->assertSessionHasErrors('review');

        $this->assertDatabaseCount('reviews', 3);
    }

    public function test_a_customer_can_edit_and_delete_their_own_review(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::where('slug', 'tablea-chocolate-200g')->firstOrFail();
        $review = Review::create([
            'product_id' => $product->id,
            'user_id' => $customer->id,
            'rating' => 3,
            'comment' => 'Original review.',
            'is_approved' => false,
        ]);

        $this->actingAs($customer)
            ->get("/products/{$product->slug}")
            ->assertOk()
            ->assertSee('Your review')
            ->assertSee('Your review is hidden from other customers.');

        $this->patch(route('reviews.update', ['product' => $product->slug, 'review' => $review]), [
            'rating' => 5,
            'comment' => 'Updated review.',
        ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Your review has been updated.');

        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'rating' => 5,
            'comment' => 'Updated review.',
            'is_approved' => false,
        ]);

        $this->delete(route('reviews.destroy', ['product' => $product->slug, 'review' => $review]))
            ->assertRedirect()
            ->assertSessionHas('status', 'Your review has been deleted.');

        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }

    public function test_a_customer_cannot_edit_or_delete_another_customers_review(): void
    {
        $owner = User::where('email', 'customer@shop.test')->firstOrFail();
        $otherCustomer = User::factory()->create();
        $product = Product::where('slug', 'tablea-chocolate-200g')->firstOrFail();
        $review = Review::create([
            'product_id' => $product->id,
            'user_id' => $owner->id,
            'rating' => 3,
            'comment' => 'Owner review.',
        ]);

        $this->actingAs($otherCustomer)
            ->patch(route('reviews.update', ['product' => $product->slug, 'review' => $review]), [
                'rating' => 1,
                'comment' => 'Unauthorized edit.',
            ])
            ->assertForbidden();

        $this->delete(route('reviews.destroy', ['product' => $product->slug, 'review' => $review]))
            ->assertForbidden();

        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'user_id' => $owner->id,
            'rating' => 3,
            'comment' => 'Owner review.',
        ]);
    }

    private function recordPurchase(User $customer, Product $product): void
    {
        $order = Order::create([
            'user_id' => $customer->id,
            'status' => Order::PAID,
            'subtotal' => $product->price,
            'discount' => 0,
            'shipping_fee' => 0,
            'total' => $product->price,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 1,
            'unit_price' => $product->price,
        ]);
    }
}
