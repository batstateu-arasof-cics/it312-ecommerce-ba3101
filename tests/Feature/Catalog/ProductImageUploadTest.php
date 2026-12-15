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

    public function test_admin_can_create_a_product_with_multiple_compact_image_paths(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Coffee', 'slug' => 'coffee']);

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'category_id' => $category->id,
                'name' => 'Coffee Gallery',
                'price' => '225.00',
                'is_active' => '1',
                'images' => [
                    UploadedFile::fake()->image('very-long-original-filename-one.jpg'),
                    UploadedFile::fake()->image('very-long-original-filename-two.png'),
                    UploadedFile::fake()->image('very-long-original-filename-three.webp'),
                ],
            ])
            ->assertRedirect(route('admin.products.index'));

        $product = Product::where('name', 'Coffee Gallery')->firstOrFail();
        $paths = $product->imagePaths();

        $this->assertCount(3, $paths);
        $this->assertLessThanOrEqual(255, strlen($product->image));
        $this->assertStringStartsWith('[', $product->image);

        foreach ($paths as $path) {
            $this->assertMatchesRegularExpression('#^products/[a-f0-9]{24}\.(jpg|png|webp)$#', $path);
            Storage::disk('public')->assertExists($path);
        }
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

    public function test_updating_can_add_images_without_replacing_existing_images(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = $this->createProduct();
        $oldPath = 'products/first.jpg';
        Storage::disk('public')->put($oldPath, 'first image');
        $product->update(['image' => $oldPath]);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), $this->validProductData([
                'images' => [UploadedFile::fake()->image('second.png')],
            ]))
            ->assertRedirect(route('admin.products.index'));

        $paths = $product->fresh()->imagePaths();
        $this->assertCount(2, $paths);
        $this->assertSame($oldPath, $paths[0]);
        Storage::disk('public')->assertExists($oldPath);
        Storage::disk('public')->assertExists($paths[1]);
    }

    public function test_admin_can_remove_one_existing_image_and_preserve_the_other(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = $this->createProduct();
        $firstPath = 'products/first.jpg';
        $secondPath = 'products/second.jpg';
        Storage::disk('public')->put($firstPath, 'first image');
        Storage::disk('public')->put($secondPath, 'second image');
        $product->update(['image' => json_encode([$firstPath, $secondPath])]);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), $this->validProductData([
                'remove_images' => [$firstPath],
            ]))
            ->assertRedirect(route('admin.products.index'));

        $this->assertSame([$secondPath], $product->fresh()->imagePaths());
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);
    }

    public function test_removing_primary_image_promotes_the_next_image(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = $this->createProduct();
        $primaryPath = 'products/primary.jpg';
        $nextPath = 'products/next.jpg';
        Storage::disk('public')->put($primaryPath, 'primary image');
        Storage::disk('public')->put($nextPath, 'next image');
        $product->update(['image' => json_encode([$primaryPath, $nextPath])]);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), $this->validProductData([
                'remove_images' => [$primaryPath],
            ]))
            ->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $this->assertSame($nextPath, $product->image);
        $this->assertSame(Storage::disk('public')->url($nextPath), $product->imageUrl());
    }

    public function test_product_cannot_have_more_than_three_images(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = $this->createProduct();
        $existingPaths = [
            'products/one.jpg',
            'products/two.jpg',
        ];
        foreach ($existingPaths as $path) {
            Storage::disk('public')->put($path, 'existing image');
        }
        $product->update(['image' => json_encode($existingPaths)]);

        $this->actingAs($admin)
            ->from(route('admin.products.edit', $product))
            ->put(route('admin.products.update', $product), $this->validProductData([
                'images' => [
                    UploadedFile::fake()->image('three.jpg'),
                    UploadedFile::fake()->image('four.jpg'),
                ],
            ]))
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHasErrors('images');

        $this->assertSame($existingPaths, $product->fresh()->imagePaths());
        foreach ($existingPaths as $path) {
            Storage::disk('public')->assertExists($path);
        }
        $this->assertCount(2, Storage::disk('public')->allFiles('products'));
    }

    public function test_serialized_gallery_over_column_limit_is_rejected_and_new_upload_is_cleaned_up(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $existingPath = 'products/'.str_repeat('a', 235).'.jpg';
        $product = $this->createProduct(['image' => $existingPath]);
        Storage::disk('public')->put($existingPath, 'existing image');

        $this->actingAs($admin)
            ->from(route('admin.products.edit', $product))
            ->put(route('admin.products.update', $product), $this->validProductData([
                'images' => [UploadedFile::fake()->image('new.png')],
            ]))
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHasErrors('images');

        $this->assertSame($existingPath, $product->fresh()->image);
        Storage::disk('public')->assertExists($existingPath);
        $this->assertSame([$existingPath], Storage::disk('public')->allFiles('products'));
    }

    public function test_admin_cannot_remove_an_image_path_not_associated_with_the_product(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = $this->createProduct(['image' => 'products/current.jpg']);
        Storage::disk('public')->put('products/current.jpg', 'current image');

        $this->actingAs($admin)
            ->from(route('admin.products.edit', $product))
            ->put(route('admin.products.update', $product), $this->validProductData([
                'remove_images' => ['products/other-product.jpg'],
            ]))
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHasErrors('remove_images');

        $this->assertSame('products/current.jpg', $product->fresh()->image);
        Storage::disk('public')->assertExists('products/current.jpg');
    }

    public function test_replacing_a_legacy_external_url_does_not_treat_it_as_a_local_file(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $legacyUrl = 'https://images.example.test/legacy.jpg';
        $product = $this->createProduct(['image' => $legacyUrl]);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), $this->validProductData([
                'image' => UploadedFile::fake()->image('replacement.jpg'),
            ]))
            ->assertRedirect(route('admin.products.index'));

        $this->assertNotSame($legacyUrl, $product->fresh()->image);
        Storage::disk('public')->assertExists($product->fresh()->image);
    }

    public function test_legacy_single_image_upload_replaces_the_existing_gallery(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $oldPaths = ['products/first.jpg', 'products/second.jpg'];
        $product = $this->createProduct(['image' => json_encode($oldPaths)]);
        foreach ($oldPaths as $path) {
            Storage::disk('public')->put($path, 'old image');
        }

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), $this->validProductData([
                'image' => UploadedFile::fake()->image('replacement.jpg'),
            ]))
            ->assertRedirect(route('admin.products.index'));

        $newPath = $product->fresh()->image;
        $this->assertSame([$newPath], $product->fresh()->imagePaths());
        foreach ($oldPaths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
        Storage::disk('public')->assertExists($newPath);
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

    public function test_model_reads_legacy_single_local_image_path(): void
    {
        $path = 'products/legacy.jpg';
        Storage::disk('public')->put($path, 'legacy image');
        $product = $this->createProduct(['image' => $path]);

        $this->assertSame([$path], $product->imagePaths());
        $this->assertSame([Storage::disk('public')->url($path)], $product->imageUrls());
        $this->assertSame(Storage::disk('public')->url($path), $product->imageUrl());
    }

    public function test_model_reads_multiple_images_stored_as_json(): void
    {
        $paths = ['products/one.jpg', 'products/two.png'];
        foreach ($paths as $path) {
            Storage::disk('public')->put($path, 'image');
        }
        $product = $this->createProduct(['image' => json_encode($paths)]);

        $this->assertSame($paths, $product->imagePaths());
        $this->assertSame(
            array_map(fn (string $path) => Storage::disk('public')->url($path), $paths),
            $product->imageUrls(),
        );
        $this->assertSame(Storage::disk('public')->url($paths[0]), $product->imageUrl());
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
            ->assertSee('name="images[]"', false);

        $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="images[]"', false);
    }

    public function test_product_details_page_renders_gallery_thumbnails(): void
    {
        $product = $this->createProduct();
        $paths = ['products/one.jpg', 'products/two.jpg'];
        foreach ($paths as $path) {
            Storage::disk('public')->put($path, 'image');
        }
        $product->update(['image' => json_encode($paths)]);
        $urls = array_map(fn (string $path) => Storage::disk('public')->url($path), $paths);

        $this->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('product-gallery-main', false)
            ->assertSee($urls[0], false)
            ->assertSee($urls[1], false)
            ->assertSee('Show product image 2');
    }

    public function test_invalid_multiple_image_formats_are_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Coffee', 'slug' => 'coffee']);

        $this->actingAs($admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'category_id' => $category->id,
                'name' => 'Invalid Gallery',
                'price' => '10',
                'is_active' => '1',
                'images' => [UploadedFile::fake()->create('notes.txt', 10, 'text/plain')],
            ])
            ->assertRedirect(route('admin.products.create'))
            ->assertSessionHasErrors('images.0');

        $this->assertDatabaseMissing('products', ['name' => 'Invalid Gallery']);
        $this->assertSame([], Storage::disk('public')->allFiles('products'));
    }

    public function test_oversized_multiple_image_upload_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Coffee', 'slug' => 'coffee']);

        $this->actingAs($admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'category_id' => $category->id,
                'name' => 'Oversized Gallery',
                'price' => '10',
                'is_active' => '1',
                'images' => [UploadedFile::fake()->image('large.jpg')->size(2049)],
            ])
            ->assertRedirect(route('admin.products.create'))
            ->assertSessionHasErrors('images.0');

        $this->assertDatabaseMissing('products', ['name' => 'Oversized Gallery']);
        $this->assertSame([], Storage::disk('public')->allFiles('products'));
    }

    public function test_failed_gallery_update_cleans_new_upload_and_preserves_old_image(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = $this->createProduct();
        $oldPath = 'products/current.jpg';
        Storage::disk('public')->put($oldPath, 'existing image');
        $product->update(['image' => $oldPath]);

        Product::updating(static fn () => false);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), $this->validProductData([
                'images' => [UploadedFile::fake()->image('new.png')],
            ]))
            ->assertSessionHas('error');

        $this->assertSame($oldPath, $product->fresh()->image);
        $this->assertSame([$oldPath], Storage::disk('public')->allFiles('products'));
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

    public function test_eligible_product_deletion_removes_all_gallery_images(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $paths = ['products/delete-one.jpg', 'products/delete-two.jpg'];
        $product = $this->createProduct(['image' => json_encode($paths)]);
        foreach ($paths as $path) {
            Storage::disk('public')->put($path, 'image');
        }

        $this->actingAs($admin)
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('success');

        foreach ($paths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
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
