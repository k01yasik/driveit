<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Category;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoriesController extends Controller
{
    public function index(): View
    {
        $all = Category::query()->orderBy('sort_order')->orderBy('id')->get()->keyBy('id');
        $children = [];
        foreach ($all as $category) {
            $children[$category->parent_id ?? 0][] = $category;
        }

        $rows = collect();
        $walk = function (int $parentId, int $depth) use (&$walk, &$rows, $children): void {
            foreach ($children[$parentId] ?? [] as $category) {
                $rows->push(['id' => $category->id, 'category' => $category, 'depth' => $depth]);
                $walk($category->id, $depth + 1);
            }
        };
        $walk(0, 0);

        // Категории с отсутствующим родителем тоже показываем.
        foreach ($all as $category) {
            if ($category->parent_id !== null && ! $all->has($category->parent_id) && ! $rows->contains('id', $category->id)) {
                $rows->push(['id' => $category->id, 'category' => $category, 'depth' => 0]);
            }
        }

        return view('admin.categories.index', [
            'categories' => $rows,
            'parents' => $all->sortBy('displayname'),
            'seo' => ['title' => 'Категории', 'description' => 'Управление категориями'],
            'activeItem' => 'admin.categories',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);

        $category = Category::query()->create($data);
        $this->syncParentFlag($category->parent_id);

        return redirect()->route('admin.categories')->with('admin_status', 'Категория создана.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $this->validateData($request, $category);

        if (isset($data['parent_id']) && $data['parent_id'] !== null) {
            if ((int) $data['parent_id'] === $category->id || $this->isDescendant($category, (int) $data['parent_id'])) {
                return back()->withErrors(['parent_id' => 'Нельзя выбрать потомка в качестве родителя.'])->withInput();
            }
        }

        $oldParent = $category->parent_id;
        $category->update($data);
        $this->syncParentFlag($oldParent);
        $this->syncParentFlag($category->parent_id);

        return redirect()->route('admin.categories')->with('admin_status', 'Категория сохранена.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->isSystem()) {
            return back()->withErrors(['category' => 'Системную категорию удалить нельзя.']);
        }
        if (Category::query()->where('parent_id', $category->id)->exists()) {
            return back()->withErrors(['category' => 'Сначала удалите вложенные категории.']);
        }
        if (DB::table('category_post')->where('category_id', $category->id)->exists()) {
            return back()->withErrors(['category' => 'В категории есть публикации.']);
        }

        $parent = $category->parent_id;
        $category->delete();
        $this->syncParentFlag($parent);

        return redirect()->route('admin.categories')->with('admin_status', 'Категория удалена.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateData(Request $request, ?Category $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:191', 'regex:/^[a-z0-9-]+$/', Rule::unique('categories', 'name')->ignore($category?->id)],
            'displayname' => ['required', 'string', 'max:191'],
            'description' => ['nullable', 'string', 'max:2000'],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'icon' => ['nullable', 'string', 'max:100'],
            'image' => ['nullable', 'string', 'max:2048'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);

        if (! array_key_exists('parent_id', $data)) {
            $data['parent_id'] = $category?->parent_id;
        }
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['has_child'] = $category?->has_child ?? false;

        return $data;
    }

    private function syncParentFlag(?int $parentId): void
    {
        if ($parentId === null) {
            return;
        }
        $parent = Category::query()->find($parentId);
        if ($parent !== null) {
            $parent->has_child = Category::query()->where('parent_id', $parent->id)->exists();
            $parent->save();
        }
    }

    private function isDescendant(Category $category, int $candidateId): bool
    {
        $current = Category::query()->find($candidateId);
        $guard = 0;
        while ($current !== null && $guard++ < 100) {
            if ((int) $current->id === (int) $category->id) {
                return true;
            }
            $current = $current->parent_id !== null ? Category::query()->find($current->parent_id) : null;
        }

        return false;
    }
}
