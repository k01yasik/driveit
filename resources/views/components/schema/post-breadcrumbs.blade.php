<script type="application/ld+json">
    {!! \Illuminate\Support\Js::encode([
        '@@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [[
            '@type' => 'ListItem',
            'position' => 1,
            'name' => 'Posts',
            'item' => route('posts.index'),
        ]],
    ]) !!}
</script>
