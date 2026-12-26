<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\NavigationItem;
use App\Services\SettingsService;
use App\Services\UserService;
use App\SocialLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContentController extends Controller
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly UserService $userService,
    ) {
    }

    public function index(): View
    {
        $values = $this->settings->all();
        $bannerImage = (string) ($values['site.banner_image'] ?? '');

        return view('admin.content.index', [
            'values' => $values,
            'bannerImages' => $this->bannerImageOptions($bannerImage),
            'bannerImageUrl' => $bannerImage !== '' ? asset($bannerImage) : '',
            'navigation' => NavigationItem::query()->orderBy('sort_order')->orderBy('id')->get(),
            'socials' => SocialLink::query()->orderBy('sort_order')->orderBy('id')->get(),
            'seo' => ['title' => 'Оформление сайта', 'description' => 'Баннер, навигация, соцсети, контакты и подвал'],
            'user' => $this->userService->getCurrentUserWithProfile(Auth::id()),
            'activeItem' => 'admin.content',
        ]);
    }

    /**
     * Варианты для медиа-пикера баннера: стандартный баннер, изображения из
     * «Медиафайлов» (публичный диск) и текущее значение, если его нет в списке.
     * Путь в настройках — относительно public: фронтенд подставляет asset($path).
     *
     * @return list<array{value:string,label:string,url:string}>
     */
    private function bannerImageOptions(string $current): array
    {
        $options = [[
            'value' => 'images/rd/photo/hero-mountains.webp',
            'label' => 'Стандартный баннер (hero-mountains.webp)',
            'url' => asset('images/rd/photo/hero-mountains.webp'),
        ]];

        $storage = Storage::disk('public');
        $paths = collect($storage->allFiles('media'))
            ->filter(static fn (string $path): bool => (bool) preg_match('/\.(jpe?g|png|gif|webp)$/i', $path))
            ->sort()
            ->values();

        foreach ($paths as $path) {
            $options[] = [
                'value' => 'storage/' . $path,
                'label' => basename($path),
                'url' => asset('storage/' . $path),
            ];
        }

        if ($current !== '' && ! in_array($current, array_column($options, 'value'), true)) {
            $options[] = [
                'value' => $current,
                'label' => basename($current),
                'url' => asset($current),
            ];
        }

        return $options;
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'banner_title' => ['nullable', 'string', 'max:255'],
            'banner_subtitle' => ['nullable', 'string', 'max:500'],
            'banner_button_text' => ['nullable', 'string', 'max:100'],
            'banner_button_url' => ['nullable', 'string', 'max:255'],
            'banner_image' => ['nullable', 'string', 'max:2048'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:100'],
            'contact_address' => ['nullable', 'string', 'max:500'],
            'footer_tagline' => ['nullable', 'string', 'max:255'],
            'footer_copyright' => ['nullable', 'string', 'max:255'],
            'footer_note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->settings->setMany([
            'site.banner_enabled' => $request->boolean('banner_enabled'),
            'site.banner_title' => (string) ($data['banner_title'] ?? ''),
            'site.banner_subtitle' => (string) ($data['banner_subtitle'] ?? ''),
            'site.banner_button_text' => (string) ($data['banner_button_text'] ?? ''),
            'site.banner_button_url' => (string) ($data['banner_button_url'] ?? ''),
            'site.banner_image' => (string) ($data['banner_image'] ?? 'images/rd/photo/hero-mountains.webp'),
            'site.contact_email' => (string) ($data['contact_email'] ?? ''),
            'site.contact_phone' => (string) ($data['contact_phone'] ?? ''),
            'site.contact_address' => (string) ($data['contact_address'] ?? ''),
            'site.footer_tagline' => (string) ($data['footer_tagline'] ?? ''),
            'site.footer_copyright' => (string) ($data['footer_copyright'] ?? ''),
            'site.footer_note' => (string) ($data['footer_note'] ?? ''),
        ]);

        return redirect()->route('admin.content')->with('admin_status', 'Оформление сохранено.');
    }

    public function storeNavigation(Request $request): RedirectResponse
    {
        NavigationItem::query()->create($this->validateNav($request));

        return redirect()->route('admin.content')->with('admin_status', 'Пункт меню добавлен.');
    }

    public function updateNavigation(Request $request, NavigationItem $item): RedirectResponse
    {
        $item->update($this->validateNav($request, $item));

        return redirect()->route('admin.content')->with('admin_status', 'Пункт меню сохранён.');
    }

    public function destroyNavigation(NavigationItem $item): RedirectResponse
    {
        $item->delete();

        return redirect()->route('admin.content')->with('admin_status', 'Пункт меню удалён.');
    }

    public function storeSocial(Request $request): RedirectResponse
    {
        SocialLink::query()->create($this->validateSocial($request));

        return redirect()->route('admin.content')->with('admin_status', 'Соцсеть добавлена.');
    }

    public function updateSocial(Request $request, SocialLink $social): RedirectResponse
    {
        $social->update($this->validateSocial($request, $social));

        return redirect()->route('admin.content')->with('admin_status', 'Соцсеть сохранена.');
    }

    public function destroySocial(SocialLink $social): RedirectResponse
    {
        $social->delete();

        return redirect()->route('admin.content')->with('admin_status', 'Соцсеть удалена.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateNav(Request $request, ?NavigationItem $item = null): array
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'url' => ['required', 'string', 'max:255'],
            'icon' => ['nullable', Rule::in(['home', 'car', 'pin', 'posts', 'calculator'])],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ]);
        $data['icon'] = $data['icon'] ?? 'home';
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_visible'] = $request->boolean('is_visible');

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSocial(Request $request, ?SocialLink $social = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'url' => ['required', 'url:http,https', 'max:255'],
            'icon' => ['nullable', Rule::in(['telegram', 'vk', 'youtube'])],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ]);
        $data['icon'] = $data['icon'] ?? 'telegram';
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_visible'] = $request->boolean('is_visible');

        return $data;
    }
}
