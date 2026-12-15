<?php

namespace Tests\Feature\Catalog;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_product_listing(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Products');
    }

    public function test_admin_can_create_a_product(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Coffee', 'slug' => 'coffee']);

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'category_id' => $category->id,
                'name' => 'Kapeng Barako',
                'slug' => 'malicious-browser-slug',
                'description' => 'Strong local coffee.',
                'price' => '220.50',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'name' => 'Kapeng Barako',
            'slug' => 'kapeng-barako',
            'category_id' => $category->id,
            'price' => 220.50,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_view_product_details(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Snacks', 'slug' => 'snacks']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Dried Mangoes',
            'slug' => 'dried-mangoes',
            'description' => 'Sweet dried mangoes.',
            'price' => 120,
            'stock' => 25,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.products.show', $product))
            ->assertOk()
            ->assertSee('Dried Mangoes')
            ->assertSee('Snacks');
    }

    public function test_admin_can_update_product_details(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $coffee = Category::create(['name' => 'Coffee', 'slug' => 'coffee']);
        $snacks = Category::create(['name' => 'Snacks', 'slug' => 'snacks']);
        $product = Product::create([
            'category_id' => $coffee->id,
            'name' => 'Old Name',
            'slug' => 'old-name',
            'description' => 'Old description.',
            'price' => 100,
            'stock' => 17,
            'image' => 'products/existing.jpg',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'category_id' => $snacks->id,
                'name' => 'New Name',
                'slug' => 'browser-must-not-control-this',
                'description' => 'New description.',
                'price' => '135.25',
                'is_active' => '0',
                'stock' => 999,
                'image' => 'products/replacement.jpg',
            ])
            ->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $this->assertSame('New Name', $product->name);
        $this->assertSame('new-name', $product->slug);
        $this->assertSame('New description.', $product->description);
        $this->assertSame('135.25', $product->price);
        $this->assertFalse($product->is_active);
        $this->assertSame(17, $product->stock);
        $this->assertSame('products/existing.jpg', $product->image);
    }

    public function test_admin_can_delete_an_eligible_product(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Home', 'slug' => 'home']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Placemat',
            'slug' => 'placemat',
            'price' => 380,
            'stock' => 10,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_product_with_order_history_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::create(['name' => 'Coffee', 'slug' => 'coffee']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Barako',
            'slug' => 'barako',
            'price' => 220,
            'stock' => 10,
            'is_active' => true,
        ]);
        $order = Order::create([
            'user_id' => $customer->id,
            'status' => Order::PENDING,
            'subtotal' => 220,
            'discount' => 0,
            'shipping_fee' => 0,
            'total' => 220,
            'payment_method' => 'cod',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 1,
            'unit_price' => 220,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_invalid_product_data_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'category_id' => 999999,
                'name' => '',
                'description' => '',
                'price' => '-1',
                'is_active' => '',
            ])
            ->assertRedirect(route('admin.products.create'))
            ->assertSessionHasErrors(['category_id', 'name', 'price', 'is_active']);
    }

    public function test_duplicate_generated_slugs_are_handled_and_update_can_keep_own_slug(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Coffee', 'slug' => 'coffee']);
        $first = Product::create([
            'category_id' => $category->id,
            'name' => 'Barako',
            'slug' => 'barako',
            'price' => 220,
            'stock' => 10,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'category_id' => $category->id,
                'name' => 'Barako',
                'price' => 240,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', ['name' => 'Barako', 'slug' => 'barako-2']);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $first), [
                'category_id' => $category->id,
                'name' => 'Barako',
                'description' => 'Updated.',
                'price' => '220',
                'is_active' => '1',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', ['id' => $first->id, 'slug' => 'barako']);
    }

    public function test_unauthenticated_users_cannot_access_admin_product_routes(): void
    {
        $this->get(route('admin.products.index'))->assertRedirect(route('login'));
    }

    public function test_non_admin_users_cannot_access_admin_product_routes(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('admin.products.index'))
            ->assertForbidden();
    }
}
