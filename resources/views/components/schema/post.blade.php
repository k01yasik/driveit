@props(['username', 'postname', 'description', 'image', 'slug', 'published' => null, 'updated' => null])

<script type="application/ld+json">
    {!! \Illuminate\Support\Js::encode([
        '@@context' => 'https://schema.org',
        '@type' => 'Article',
        'author' => $username,
        'name' => $postname,
        'description' => $description,
        'image' => $image,
        'url' => route('posts.show', ['slug' => $slug]),
        'headline' => $postname,
        ...($published ? ['datePublished' => $published] : []),
        ...($updated ? ['dateModified' => $updated] : []),
    ]) !!}
</script>
