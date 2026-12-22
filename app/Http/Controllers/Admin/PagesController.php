<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PagesController extends Controller
{
    public function index(): View
    {
        return view('admin.pages.index', [
            'pages' => Page::query()->orderBy('title')->get(),
            'seo' => ['title' => 'Страницы', 'description' => 'Статические страницы сайта'],
            'activeItem' => 'admin.pages',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Page::query()->create($this->validateData($request));

        return redirect()->route('admin.pages')->with('admin_status', 'Страница создана.');
    }

    public function update(Request $request, Page $page): RedirectResponse
    {
        $page->update($this->validateData($request, $page));

        return redirect()->route('admin.pages')->with('admin_status', 'Страница сохранена.');
    }

    public function destroy(Page $page): RedirectResponse
    {
        $page->delete();

        return redirect()->route('admin.pages')->with('admin_status', 'Страница удалена.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateData(Request $request, ?Page $page = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:191', 'regex:/^[a-z0-9-]+$/', Rule::unique('pages', 'slug')->ignore($page?->id)],
            'body' => ['nullable', 'string', 'max:200000'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $data['body'] = $data['body'] ?? '';
        $data['is_published'] = $request->boolean('is_published');

        return $data;
    }
}
