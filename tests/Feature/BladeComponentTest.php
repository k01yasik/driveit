<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class BladeComponentTest extends TestCase
{
    public function test_article_schema_preserves_text_and_encodes_it_as_json(): void
    {
        $title = 'Тест "DriveIt" & </script>';
        $description = "Первая строка\nВторая строка";
        $published = '2026-01-02T03:04:05+00:00';
        $updated = '2026-02-02T03:04:05+00:00';

        $html = Blade::render(
            '<x-schema.post username="author" :postname="$title" :description="$description"
                image="/image.png" slug="test-post" :published="$published" :updated="$updated" />',
            compact('title', 'description', 'published', 'updated'),
        );

        $this->assertSame(1, substr_count($html, '</script>'));
        preg_match('~<script type="application/ld\+json">\s*(.*?)\s*</script>~s', $html, $matches);
        $schema = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('https://schema.org', $schema['@context']);
        $this->assertSame('Article', $schema['@type']);
        $this->assertSame($title, $schema['headline']);
        $this->assertSame($description, $schema['description']);
        $this->assertSame(route('posts.show', ['slug' => 'test-post']), $schema['url']);
        $this->assertSame($published, $schema['datePublished']);
        $this->assertSame($updated, $schema['dateModified']);
    }

    public function test_components_accept_optional_html_attributes(): void
    {
        $html = Blade::render(
            '<x-avatar.image src="/avatar.svg" width="48" loading="lazy" />
             <x-post.link href="/posts/example" aria-label="Read post"><x-post.name>Example</x-post.name></x-post.link>',
        );

        $this->assertStringContainsString('alt=""', $html);
        $this->assertStringContainsString('width="48"', $html);
        $this->assertStringContainsString('loading="lazy"', $html);
        $this->assertStringContainsString('aria-label="Read post"', $html);
        $this->assertMatchesRegularExpression('~<h2\s*>Example</h2>~', $html);
    }
}
