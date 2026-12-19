@if (!empty($suggestPosts))
    <section class="rd-post-related" aria-labelledby="related-title">
        <div class="rd-section-head">
            <div>
                <h2 id="related-title">Похожие записи</h2>
                <p class="rd-section-head__sub">Другие материалы по теме.</p>
            </div>
        </div>
        <div class="rd-post-related__list">
            @foreach ($suggestPosts as $post)
                @if (($post['rd_variant'] ?? 'journal') === 'article')
                    <x-rd.post-article :post="$post" />
                @else
                    <x-rd.post-journal :post="$post" :type="$post['rd_type'] ?? null" />
                @endif
            @endforeach
        </div>
    </section>
@endif
