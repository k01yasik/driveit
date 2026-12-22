<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Page;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageShowController extends Controller
{
    public function show(Request $request, string $slug): View
    {
        $page = Page::query()->published()->where('slug', $slug)->firstOrFail();

        return view('page.show', [
            'page' => $page,
            'seo' => [
                'title' => $page->meta_title ?: $page->title,
                'description' => $page->meta_description ?: '',
            ],
        ]);
    }
}
