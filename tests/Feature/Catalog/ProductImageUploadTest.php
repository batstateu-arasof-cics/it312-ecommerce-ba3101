<?php

namespace Tests\Feature\Catalog;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductImageUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_admin_can_upload_an_image_when_creating_a_product(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Coffee', 'slug' => 'coffee']);

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'category_id' => $category->id,
                'name' => 'Uploaded Coffee',
                'description' => 'A product with an image.',
                'price' => '225.00',
                'is_active' => '1',
                'image' => UploadedFile::fake()->image('coffee.jpg'),
            ])
            ->assertRedirect(route('admin.products.index'));

        $product = Product::where('name', 'Uploaded Coffee')->firstOrFail();

        $this->assertStringStartsWith('products/', $product->image);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'image' => $product->image,
        ]);
        Storage::disk('public')->assertExists($product->image);
    }

    public function test_invalid_image_file_type_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Coffee', 'slug' => 'coffee']);

        $this->actingAs($admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'category_id' => $category->id,
                'name' => 'Text File Product',
                'price' => '10',
                'is_active' => '1',
                'image' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
            ])
            ->assertRedirect(route('admin.products.create'))
            ->assertSessionHasErrors('image');

        $this->assertDatabaseMissing('products', ['name' => 'Text File Product']);
        $this->assertSame([], Storage::disk('public')->allFiles('products'));
    }

    public function test_image_larger_than_two_megabytes_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Coffee', 'slug' => 'coffee']);

        $this->actingAs($admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'category_id' => $category->id,
                'name' => 'Oversized Image Product',
                'price' => '10',
                'is_active' => '1',
                'image' => UploadedFile::fake()->image('large.jpg')->size(2049),
            ])
            ->assertRedirect(route('admin.products.create'))
            ->assertSessionHasErrors('image');

        $this->assertDatabaseMissing('products', ['name' => 'Oversized Image Product']);
        $this->assertSame([], Storage::disk('public')->allFiles('products'));
    }

    public function test_updating_without_a_new_upload_preserves_the_existing_image(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = $this->createProduct();
        $oldPath = 'products/current.jpg';
        Storage::disk('public')->put($oldPath, 'existing image');
        $product->update(['image' => $oldPath]);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), $this->validProductData())
            ->assertRedirect(route('admin.products.index'));

        $this->assertSame($oldPath, $product->fresh()->image);
        Storage::disk('public')->assertExists($oldPath);
    }

    public function test_replacing_an_image_stores_the_new_file_and_removes_the_old_one(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = $this->createProduct();
        $oldPath = 'products/current.jpg';
        Storage::disk('public')->put($oldPath, 'existing image');
        $product->update(['image' => $oldPath]);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), $this->validProductData([
                'image' => UploadedFile::fake()->image('replacement.png'),
            ]))
            ->assertRedirect(route('admin.products.index'));

        $newPath = $product->fresh()->image;
        $this->assertNotSame($oldPath, $newPath);
        $this->assertStringStartsWith('products/', $newPath);
        Storage::disk('public')->assertExists($newPath);
        Storage::disk('public')->assertMissing($oldPath);
    }

    public function test_failed_update_keeps_old_image_and_cleans_up_new_upload(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = $this->createProduct();
        $oldPath = 'products/current.jpg';
        Storage::disk('public')->put($oldPath, 'existing image');
        $product->update(['image' => $oldPath]);

        Product::updating(static fn () => false);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), $this->validProductData([
                'image' => UploadedFile::fake()->image('replacement.jpg'),
            ]))
            ->assertSessionHas('error');

        $this->assertSame($oldPath, $product->fresh()->image);
        Storage::disk('public')->assertExists($oldPath);
        $this->assertSame([$oldPath], Storage::disk('public')->allFiles('products'));
    }

    public function test_image_url_uses_the_public_disk_url_for_an_existing_image(): void
    {
        $path = 'products/coffee.jpg';
        Storage::disk('public')->put($path, 'image contents');
        $product = $this->createProduct(['image' => $path]);

        $this->assertSame(Storage::disk('public')->url($path), $product->imageUrl());
        $this->assertTrue($product->hasUsableImage());
    }

    public function test_missing_or_empty_image_returns_the_existing_fallback(): void
    {
        $product = $this->createProduct();
        $fallback = 'https://placehold.co/400x300?text='.urlencode($product->name);

        $this->assertSame($fallback, $product->imageUrl());
        $this->assertFalse($product->hasUsableImage());

        $product->image = '';
        $this->assertSame($fallback, $product->imageUrl());
        $this->assertFalse($product->hasUsableImage());

        $product->image = 'products/missing.jpg';
        $this->assertSame($fallback, $product->imageUrl());
        $this->assertFalse($product->hasUsableImage());
    }

    public function test_legacy_http_image_url_is_preserved(): void
    {
        $legacyUrl = 'https://images.example.test/legacy.jpg';
        $product = $this->createProduct(['image' => $legacyUrl]);

        $this->assertSame($legacyUrl, $product->imageUrl());
        $this->assertTrue($product->hasUsableImage());
    }

    public function test_admin_listing_and_details_display_images_or_fallbacks(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = $this->createProduct();
        $imagePath = 'products/coffee.jpg';
        Storage::disk('public')->put($imagePath, 'image contents');
        $product->update(['image' => $imagePath]);
        $imageUrl = Storage::disk('public')->url($imagePath);

        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee($imageUrl, false);

        $this->actingAs($admin)
            ->get(route('admin.products.show', $product))
            ->assertOk()
            ->assertSee($imageUrl, false);

        $product->update(['image' => null]);

        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertSee('No image available');

        $this->actingAs($admin)
            ->get(route('admin.products.show', $product))
            ->assertSee('No image available.');
    }

    public function test_admin_create_and_edit_forms_accept_image_uploads(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = $this->createProduct();

        $this->actingAs($admin)
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="image"', false);

        $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="image"', false);
    }

    public function test_eligible_product_deletion_removes_its_image(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = $this->createProduct(['image' => 'products/delete-me.jpg']);
        Storage::disk('public')->put($product->image, 'image contents');

        $this->actingAs($admin)
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        Storage::disk('public')->assertMissing('products/delete-me.jpg');
    }

    public function test_order_history_blocked_deletion_does_not_remove_its_image(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $product = $this->createProduct(['image' => 'products/ordered.jpg']);
        Storage::disk('public')->put($product->image, 'image contents');
        $order = Order::create([
            'user_id' => $customer->id,
            'status' => Order::PENDING,
            'subtotal' => 100,
            'discount' => 0,
            'shipping_fee' => 0,
            'total' => 100,
            'payment_method' => 'cod',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 1,
            'unit_price' => 100,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('products', ['id' => $product->id]);
        Storage::disk('public')->assertExists('products/ordered.jpg');
    }

    private function createProduct(array $overrides = []): Product
    {
        $category = Category::firstOrCreate(
            ['slug' => 'coffee'],
            ['name' => 'Coffee'],
        );

        return Product::create(array_merge([
            'category_id' => $category->id,
            'name' => 'Test Coffee',
            'slug' => 'test-coffee',
            'description' => 'Test description.',
            'price' => 100,
            'stock' => 10,
            'is_active' => true,
        ], $overrides));
    }

    private function validProductData(array $overrides = []): array
    {
        return array_merge([
            'category_id' => Category::where('slug', 'coffee')->value('id'),
            'name' => 'Test Coffee',
            'description' => 'Updated description.',
            'price' => '125.00',
            'is_active' => '1',
        ], $overrides);
    }
}
