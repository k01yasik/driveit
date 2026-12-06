{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<rss
        xmlns:yandex="http://news.yandex.ru"
        xmlns:media="http://search.yahoo.com/mrss/"
        xmlns:turbo="http://turbo.yandex.ru"
        version="2.0">
    <channel>
        <title>{{ config('app.name') }}</title>
        <link>{{ $baseUrl }}</link>
        <description>{{ __('Latest posts') }}</description>
        @foreach($data as $item)
            <item turbo="true">
                <link>{{ $item['link'] }}</link>
                <turbo:content>
                    <![CDATA[
                        <header>
                            <h1>{{ $item['name'] }}</h1>
                        </header>
                        <img src="{{ $item['image'] }}" />
                        {!! $item['caption'] !!}
                    ]]>
                </turbo:content>
            </item>
        @endforeach
    </channel>
</rss>
