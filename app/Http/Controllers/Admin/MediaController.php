<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Image;
use App\Post;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MediaController extends Controller
{
    public function __construct(private readonly SettingsService $settings)
    {
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $type = in_array($request->query('type'), ['image', 'document'], true) ? (string) $request->query('type') : '';

        $items = collect(Storage::disk('public')->allFiles())
            ->filter(fn (string $path): bool => ! str_starts_with($path, '.') && ! str_contains($path, 'framework/'))
            ->map(function (string $path): array {
                $size = Storage::disk('public')->size($path);
                $mime = Storage::disk('public')->mimeType($path) ?: '';
                $isImage = str_starts_with($mime, 'image/') || (bool) preg_match('/\.(jpe?g|png|gif|webp|svg|bmp)$/i', $path);

                return [
                    'path' => $path,
                    'name' => basename($path),
                    'size' => (int) $size,
                    'type' => $isImage ? 'image' : 'document',
                    'mime' => $mime,
                    'url' => Storage::disk('public')->url($path),
                    'modified' => Storage::disk('public')->lastModified($path),
                ];
            })
            ->filter(function (array $item) use ($q, $type): bool {
                if ($type !== '' && $item['type'] !== $type) {
                    return false;
                }
                if ($q !== '' && stripos($item['name'], $q) === false && stripos($item['path'], $q) === false) {
                    return false;
                }

                return true;
            })
            ->sortByDesc('modified')
            ->values();

        return view('admin.media.index', [
            'files' => (object) ['items' => $items],
            'q' => $q,
            'type' => $type,
            'seo' => ['title' => 'Медиафайлы', 'description' => 'Загруженные файлы сайта'],
            'activeItem' => 'admin.media',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $maxKb = max(1, (int) $this->settings->get('publications.file_size', 10)) * 1024;
        $request->validate([
            'file' => ['required', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:' . $maxKb],
        ]);

        $request->file('file')->store('media', 'public');

        return redirect()->route('admin.media')->with('admin_status', 'Файл загружен.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'path' => ['required', 'string'],
        ]);
        $path = $data['path'];

        if (str_contains($path, '..') || ! Storage::disk('public')->exists($path)) {
            return redirect()->route('admin.media')->withErrors(['path' => 'Файл не найден.']);
        }

        $url = Storage::disk('public')->url($path);
        if (Post::query()->where('image_path', $url)->orWhere('image_path', $path)->exists()) {
            return redirect()->route('admin.media')->withErrors(['path' => 'Файл используется как обложка публикации.']);
        }

        $images = Image::query()->where('path', $path)->orWhere('url', $url)->get();
        foreach ($images as $image) {
            $image->delete();
        }

        Storage::disk('public')->delete($path);

        return redirect()->route('admin.media')->with('admin_status', 'Файл удалён.');
    }
}
