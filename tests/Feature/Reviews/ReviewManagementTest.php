<?php

namespace Tests\Feature\Reviews;

use App\Contracts\ReviewServiceInterface;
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

    public function test_admin_can_hide_and_restore_reviews_but_customers_cannot_moderate(): void
    {
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::where('slug', 'tablea-chocolate-200g')->firstOrFail();
        $review = Review::create([
            'product_id' => $product->id,
            'user_id' => $customer->id,
            'rating' => 5,
            'comment' => 'A review to moderate.',
        ]);

        $this->actingAs($customer)->get(route('admin.reviews.index'))->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertSee('A review to moderate.');

        $this->actingAs($customer)
            ->patch(route('admin.reviews.toggle', $review))
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('admin.reviews.toggle', $review))
            ->assertRedirect()
            ->assertSessionHas('status', 'Review has been hidden.');

        $this->assertFalse($review->fresh()->is_approved);
        $this->assertNull(app(ReviewServiceInterface::class)->getAverageRating($product->id));
        $this->get("/products/{$product->slug}")->assertDontSee('A review to moderate.');

        $this->patch(route('admin.reviews.toggle', $review))
            ->assertRedirect()
            ->assertSessionHas('status', 'Review is now visible.');

        $this->assertTrue($review->fresh()->is_approved);
        $this->assertSame(5.0, app(ReviewServiceInterface::class)->getAverageRating($product->id));
    }

    public function test_star_breakdown_counts_approved_reviews_and_includes_zero_counts(): void
    {
        $product = Product::where('slug', 'tablea-chocolate-200g')->firstOrFail();
        Review::query()->where('product_id', $product->id)->delete();

        foreach ([5, 5, 3] as $rating) {
            Review::create([
                'product_id' => $product->id,
                'user_id' => User::factory()->create()->id,
                'rating' => $rating,
                'comment' => 'Approved review.',
            ]);
        }

        Review::create([
            'product_id' => $product->id,
            'user_id' => User::factory()->create()->id,
            'rating' => 4,
            'comment' => 'Hidden review.',
            'is_approved' => false,
        ]);

        $this->assertSame(
            [1 => 0, 2 => 0, 3 => 1, 4 => 0, 5 => 2],
            app(ReviewServiceInterface::class)->getRatingBreakdown($product->id),
        );

        $this->get("/products/{$product->slug}")
            ->assertOk()
            ->assertSee('5 stars: 2')
            ->assertSee('4 stars: 0')
            ->assertSee('3 stars: 1')
            ->assertSee('2 stars: 0')
            ->assertSee('1 star: 0');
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
