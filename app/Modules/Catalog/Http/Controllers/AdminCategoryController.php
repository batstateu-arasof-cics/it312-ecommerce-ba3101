<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminCategoryController extends Controller
{
    public function index()
    {
        $categories = Category::with('parent')
            ->withCount('products')
            ->orderBy('name')
            ->paginate(15);

        return view('catalog::admin.categories.index', compact('categories'));
    }

    public function create()
    {
        $categories = $this->availableParentCategories();
        $category = null;

        return view('catalog::admin.categories.create', compact('categories', 'category'));
    }

    public function store(Request $request)
    {
        $data = $this->validateCategory($request);
        $data['slug'] = $this->uniqueSlug(Str::slug($data['name']));

        Category::create([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'parent_id' => $data['parent_id'] ?? null,
        ]);

        return redirect()->route('admin.categories.index')
            ->with('success', 'Category created successfully.');
    }

    public function edit(Category $category)
    {
        $categories = $this->availableParentCategories($category);

        return view('catalog::admin.categories.edit', compact('category', 'categories'));
    }

    public function update(Request $request, Category $category)
    {
        $data = $this->validateCategory($request);
        $parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;

        if ($parentId !== null && $this->parentSelectionCreatesCycle($category, $parentId)) {
            return back()->withInput()->withErrors([
                'parent_id' => 'A category cannot be its own parent or a descendant of itself.',
            ]);
        }

        $slug = $data['name'] === $category->name
            ? $category->slug
            : $this->uniqueSlug(Str::slug($data['name']), $category->id);

        $category->update([
            'name' => $data['name'],
            'slug' => $slug,
            'parent_id' => $parentId,
        ]);

        return redirect()->route('admin.categories.index')
            ->with('success', 'Category updated successfully.');
    }

    public function destroy(Category $category)
    {
        try {
            $deleted = DB::transaction(function () use ($category): bool {
                $lockedCategory = Category::query()
                    ->whereKey($category->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedCategory->products()->exists()) {
                    return false;
                }

                return (bool) $lockedCategory->delete();
            });
        } catch (QueryException) {
            return redirect()->route('admin.categories.index')
                ->with('error', 'The category could not be deleted. Reassign its products first.');
        }

        if (! $deleted) {
            return redirect()->route('admin.categories.index')
                ->with('error', 'This category has products. Reassign them before deleting the category.');
        }

        return redirect()->route('admin.categories.index')
            ->with('success', 'Category deleted successfully.');
    }

    private function validateCategory(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
        ], [
            'name.required' => 'Please enter a category name.',
            'parent_id.exists' => 'The selected parent category does not exist.',
        ]);
    }

    private function parentSelectionCreatesCycle(Category $category, int $parentId): bool
    {
        $visited = [];
        $currentId = $parentId;

        while ($currentId !== null) {
            if ($currentId === $category->id || isset($visited[$currentId])) {
                return true;
            }

            $visited[$currentId] = true;
            $currentId = Category::query()->whereKey($currentId)->value('parent_id');
            $currentId = $currentId === null ? null : (int) $currentId;
        }

        return false;
    }

    private function availableParentCategories(?Category $category = null)
    {
        $excludedIds = [];

        if ($category !== null) {
            $pendingIds = [$category->id];

            while ($pendingIds !== []) {
                $currentId = array_pop($pendingIds);

                if (in_array($currentId, $excludedIds, true)) {
                    continue;
                }

                $excludedIds[] = $currentId;
                $pendingIds = array_merge(
                    $pendingIds,
                    Category::query()->where('parent_id', $currentId)->pluck('id')->all(),
                );
            }
        }

        return Category::query()
            ->when($excludedIds !== [], fn ($query) => $query->whereNotIn('id', $excludedIds))
            ->orderBy('name')
            ->get();
    }

    private function uniqueSlug(string $baseSlug, ?int $ignoreCategoryId = null): string
    {
        $baseSlug = $baseSlug !== '' ? $baseSlug : 'category';
        $slug = $baseSlug;
        $number = 2;

        while ($this->slugExists($slug, $ignoreCategoryId)) {
            $slug = $baseSlug.'-'.$number;
            $number++;
        }

        return $slug;
    }

    private function slugExists(string $slug, ?int $ignoreCategoryId = null): bool
    {
        $query = Category::query()->where('slug', $slug);

        if ($ignoreCategoryId !== null) {
            $query->where('id', '!=', $ignoreCategoryId);
        }

        return $query->exists();
    }
}
