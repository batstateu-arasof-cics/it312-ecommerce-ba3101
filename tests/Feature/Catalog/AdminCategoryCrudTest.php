<?php

namespace Tests\Feature\Catalog;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCategoryCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_category_listing(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Category::create(['name' => 'Coffee', 'slug' => 'coffee']);

        $this->actingAs($admin)
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('Categories')
            ->assertSee('Coffee')
            ->assertSee('coffee')
            ->assertSee('Root category');
    }

    public function test_admin_can_render_category_create_and_edit_forms(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Coffee', 'slug' => 'coffee']);

        $this->actingAs($admin)
            ->get(route('admin.categories.create'))
            ->assertOk()
            ->assertSee('Create category')
            ->assertSee('name="name"', false)
            ->assertSee('name="parent_id"', false);

        $this->actingAs($admin)
            ->get(route('admin.categories.edit', $category))
            ->assertOk()
            ->assertSee('Edit category')
            ->assertSee('Current slug:');
    }

    public function test_category_listing_is_paginated(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        for ($number = 1; $number <= 16; $number++) {
            Category::create([
                'name' => 'Category '.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
                'slug' => 'category-'.$number,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('Category 01')
            ->assertDontSee('Category 16')
            ->assertSee('page=2');
    }

    public function test_admin_can_create_a_category_with_a_generated_slug_and_parent(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $parent = Category::create(['name' => 'Food', 'slug' => 'food']);

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Coffee & Tea',
                'parent_id' => $parent->id,
                'slug' => 'browser-provided-slug',
            ])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('categories', [
            'name' => 'Coffee & Tea',
            'slug' => 'coffee-tea',
            'parent_id' => $parent->id,
        ]);
    }

    public function test_admin_can_edit_a_category(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $parent = Category::create(['name' => 'Food', 'slug' => 'food']);
        $category = Category::create(['name' => 'Coffee', 'slug' => 'coffee']);

        $this->actingAs($admin)
            ->put(route('admin.categories.update', $category), [
                'name' => 'Tea',
                'parent_id' => $parent->id,
            ])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Tea',
            'slug' => 'tea',
            'parent_id' => $parent->id,
        ]);
    }

    public function test_admin_can_delete_an_empty_category(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Seasonal', 'slug' => 'seasonal']);

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_generated_category_slugs_are_unique(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        foreach (['Coffee', 'Coffee'] as $name) {
            $this->actingAs($admin)
                ->post(route('admin.categories.store'), ['name' => $name])
                ->assertRedirect(route('admin.categories.index'));
        }

        $this->assertDatabaseHas('categories', ['name' => 'Coffee', 'slug' => 'coffee']);
        $this->assertDatabaseHas('categories', ['name' => 'Coffee', 'slug' => 'coffee-2']);
    }

    public function test_updating_a_category_with_the_same_name_preserves_its_slug(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Category::create(['name' => 'Coffee', 'slug' => 'coffee']);
        $category = Category::create(['name' => 'Coffee', 'slug' => 'coffee-2']);

        $this->actingAs($admin)
            ->put(route('admin.categories.update', $category), ['name' => 'Coffee'])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Coffee',
            'slug' => 'coffee-2',
        ]);
    }

    public function test_invalid_category_data_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), ['name' => ''])
            ->assertRedirect(route('admin.categories.create'))
            ->assertSessionHasErrors('name');
    }

    public function test_invalid_parent_category_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), [
                'name' => 'Coffee',
                'parent_id' => 999999,
            ])
            ->assertRedirect(route('admin.categories.create'))
            ->assertSessionHasErrors('parent_id');
    }

    public function test_category_cannot_be_its_own_parent(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Coffee', 'slug' => 'coffee']);

        $this->actingAs($admin)
            ->from(route('admin.categories.edit', $category))
            ->put(route('admin.categories.update', $category), [
                'name' => $category->name,
                'parent_id' => $category->id,
            ])
            ->assertRedirect(route('admin.categories.edit', $category))
            ->assertSessionHasErrors('parent_id');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'parent_id' => null,
        ]);
    }

    public function test_category_cannot_become_its_descendants_parent(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $root = Category::create(['name' => 'Food', 'slug' => 'food']);
        $child = Category::create([
            'name' => 'Coffee',
            'slug' => 'coffee',
            'parent_id' => $root->id,
        ]);
        $grandchild = Category::create([
            'name' => 'Beans',
            'slug' => 'beans',
            'parent_id' => $child->id,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.categories.edit', $root))
            ->put(route('admin.categories.update', $root), [
                'name' => $root->name,
                'parent_id' => $grandchild->id,
            ])
            ->assertRedirect(route('admin.categories.edit', $root))
            ->assertSessionHasErrors('parent_id');

        $this->assertDatabaseHas('categories', [
            'id' => $root->id,
            'parent_id' => null,
        ]);
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Coffee', 'slug' => 'coffee']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Test Coffee',
            'slug' => 'test-coffee',
            'price' => 100,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('error', 'This category has products. Reassign them before deleting the category.');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'category_id' => $category->id]);
    }

    public function test_deleting_a_parent_preserves_children_as_root_categories(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $parent = Category::create(['name' => 'Food', 'slug' => 'food']);
        $child = Category::create([
            'name' => 'Coffee',
            'slug' => 'coffee',
            'parent_id' => $parent->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $parent))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('categories', ['id' => $parent->id]);
        $this->assertDatabaseHas('categories', [
            'id' => $child->id,
            'parent_id' => null,
        ]);
    }

    public function test_unauthenticated_users_cannot_access_category_admin_routes(): void
    {
        $this->get(route('admin.categories.index'))
            ->assertRedirect(route('login'));
    }

    public function test_non_admin_users_cannot_access_category_admin_routes(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('admin.categories.index'))
            ->assertForbidden();
    }
}
