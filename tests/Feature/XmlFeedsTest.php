<?php

namespace Tests\Feature;

use App\Services\PostService;
use DOMDocument;
use DOMXPath;
use Tests\TestCase;

class XmlFeedsTest extends TestCase
{
    public function test_sitemap_uses_the_configured_url_and_links_to_existing_post_pages(): void
    {
        config(['app.url' => 'https://driveit.example/', 'pagination.postsPerPage' => 1]);
        $this->mock(PostService::class)
            ->shouldReceive('getPostsForSitemap')->once()->andReturn([
                ['slug' => 'first'],
                ['slug' => 'second'],
            ]);

        $response = $this->get('http://localhost/sitemap.xml');
        $response->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $document = new DOMDocument();
        $this->assertTrue($document->loadXML($response->getContent()));
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $locations = [];

        foreach ($xpath->query('/s:urlset/s:url/s:loc') as $location) {
            $this->assertStringStartsWith('https://driveit.example/', $location->textContent);
            $locations[] = $location->textContent;
        }

        $this->assertContains('https://driveit.example/category/auto', $locations);
        $this->assertContains('https://driveit.example/posts/first', $locations);
        $this->assertContains('https://driveit.example/posts/page/2', $locations);
        $this->assertNotContains('https://driveit.example/posts/page/3', $locations);
        $this->assertNotContains('https://driveit.example/goods', $locations);
    }

    public function test_turbo_rss_contains_channel_metadata_and_preserves_cdata_in_post_content(): void
    {
        config(['app.url' => 'https://driveit.example/', 'app.name' => 'Drive & Co']);
        $caption = '<p>Текст с ]]></p>';
        $this->mock(PostService::class)
            ->shouldReceive('getPostsForSitemap')->once()->andReturn([
                [
                    'slug' => 'first',
                    'name' => 'Масло & фильтры',
                    'image_path' => '/images/first.jpg',
                    'caption' => $caption,
                ],
            ]);

        $response = $this->get('http://localhost/turbo.rss');
        $response->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8');

        $document = new DOMDocument();
        $this->assertTrue($document->loadXML($response->getContent()));
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('turbo', 'http://turbo.yandex.ru');

        $this->assertSame('Drive & Co', $xpath->evaluate('string(/rss/channel/title)'));
        $this->assertSame('https://driveit.example', $xpath->evaluate('string(/rss/channel/link)'));
        $this->assertNotEmpty($xpath->evaluate('string(/rss/channel/description)'));
        $this->assertSame('https://driveit.example/posts/first', $xpath->evaluate('string(/rss/channel/item/link)'));
        $content = $xpath->evaluate('string(/rss/channel/item/turbo:content)');
        $this->assertStringContainsString('<h1>Масло &amp; фильтры</h1>', $content);
        $this->assertStringContainsString($caption, $content);
    }
}
