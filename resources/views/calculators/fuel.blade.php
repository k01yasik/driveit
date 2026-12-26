@extends('layouts.rd', ['hideHero' => true])

@section('content')
    @php
        $val = fn (string $key, string $default = ''): string => (string) ($input[$key] ?? $default);
    @endphp

    <div class="rd-container">
        <article class="rd-static-page">
            <nav class="rd-friends-crumbs" aria-label="Навигация">
                <a href="{{ route('page.home') }}">Главная</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('calculators.index') }}">Калькуляторы</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Расход топлива</span>
            </nav>

            <header class="rd-static-page__head">
                <h1>Калькулятор расхода топлива</h1>
                <p class="rd-static-page__lead">
                    Стоимость поездки по расходу, цене топлива и расстоянию — и фактический расход
                    по заправке: пробег, залитые литры и цена. Литры, рубли и цена километра.
                </p>
            </header>

            <div class="rd-static-page__card">
                <form class="rd-calc" method="POST" action="{{ route('calculators.fuel') }}" aria-label="Стоимость поездки">
                    @csrf
                    <input type="hidden" name="mode" value="trip">

                    <h2 class="rd-calc__group-title">Стоимость поездки</h2>

                    <div class="rd-calc__grid rd-calc__grid--3">
                        <div class="rd-field">
                            <label for="trip_consumption">Расход топлива, л/100 км</label>
                            <input id="trip_consumption" type="number" name="trip_consumption" value="{{ $val('trip_consumption', '8.5') }}"
                                   min="0.1" max="100" step="any" inputmode="decimal" placeholder="8.5"
                                   @if ($errors->has('trip_consumption')) aria-invalid="true" aria-describedby="trip_consumption-error" @endif>
                            @if ($errors->has('trip_consumption'))
                                <p class="rd-field__error" id="trip_consumption-error" role="alert">{{ $errors->first('trip_consumption') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="trip_price">Цена топлива, ₽/л</label>
                            <input id="trip_price" type="number" name="trip_price" value="{{ $val('trip_price', '62') }}"
                                   min="1" max="1000" step="any" inputmode="decimal" placeholder="62"
                                   @if ($errors->has('trip_price')) aria-invalid="true" aria-describedby="trip_price-error" @endif>
                            @if ($errors->has('trip_price'))
                                <p class="rd-field__error" id="trip_price-error" role="alert">{{ $errors->first('trip_price') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="trip_distance">Расстояние, км</label>
                            <input id="trip_distance" type="number" name="trip_distance" value="{{ $val('trip_distance', '500') }}"
                                   min="1" max="100000" step="any" inputmode="decimal" placeholder="500"
                                   @if ($errors->has('trip_distance')) aria-invalid="true" aria-describedby="trip_distance-error" @endif>
                            @if ($errors->has('trip_distance'))
                                <p class="rd-field__error" id="trip_distance-error" role="alert">{{ $errors->first('trip_distance') }}</p>
                            @endif
                        </div>
                    </div>

                    <p class="rd-field__hint">
                        Расход по паспорту или по бортовому компьютеру; цена — с заправки, где обычно заправляетесь.
                    </p>

                    <button type="submit" class="rd-btn rd-btn--primary rd-calc__submit">Рассчитать поездку</button>
                </form>
            </div>

            @if ($trip)
                @php
                    $num = fn (float $v): string => rtrim(rtrim(number_format($v, 2, ',', ''), '0'), ',');
                    $money = fn (float $v): string => number_format((float) round($v), 0, ',', ' ') . ' ₽';
                    $money2 = fn (float $v): string => number_format($v, 2, ',', ' ') . ' ₽';
                @endphp

                <section class="rd-static-page__card rd-calc-result" aria-labelledby="calc-result-title">
                    <h2 class="rd-calc-result__title" id="calc-result-title">Результат расчёта</h2>

                    <p class="rd-calc-result__range">
                        Стоимость поездки: <strong><span class="rd-calc-result__sum">{{ $money($trip->cost) }}</span></strong>
                        <span class="rd-calc-result__note">{{ $num($trip->liters) }} л · {{ $num($trip->costPerKm) }} ₽ за километр</span>
                    </p>

                    <dl class="rd-calc-result__rows">
                        <div class="rd-calc-result__row">
                            <dt>Расход топлива</dt>
                            <dd>{{ $num($trip->consumption) }} л/100 км</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Расстояние</dt>
                            <dd>{{ $num($trip->distance) }} км</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Топливо на поездку</dt>
                            <dd>{{ $num($trip->liters) }} л</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Цена топлива</dt>
                            <dd>{{ $num($trip->price) }} ₽/л</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Цена одного километра</dt>
                            <dd>{{ $num($trip->costPerKm) }} ₽</dd>
                        </div>
                        <div class="rd-calc-result__row rd-calc-result__row--total">
                            <dt>Стоимость поездки</dt>
                            <dd>{{ $money($trip->cost) }}</dd>
                        </div>
                    </dl>
                </section>
            @endif

            <div class="rd-static-page__card">
                <form class="rd-calc" method="POST" action="{{ route('calculators.fuel') }}" aria-label="Фактический расход по заправке">
                    @csrf
                    <input type="hidden" name="mode" value="actual">

                    <h2 class="rd-calc__group-title">Фактический расход по заправке</h2>

                    <div class="rd-calc__grid rd-calc__grid--3">
                        <div class="rd-field">
                            <label for="actual_distance">Пройденный путь, км</label>
                            <input id="actual_distance" type="number" name="actual_distance" value="{{ $val('actual_distance', '450') }}"
                                   min="1" max="100000" step="any" inputmode="decimal" placeholder="450"
                                   @if ($errors->has('actual_distance')) aria-invalid="true" aria-describedby="actual_distance-error" @endif>
                            @if ($errors->has('actual_distance'))
                                <p class="rd-field__error" id="actual_distance-error" role="alert">{{ $errors->first('actual_distance') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="actual_liters">Залито топлива, л</label>
                            <input id="actual_liters" type="number" name="actual_liters" value="{{ $val('actual_liters', '38') }}"
                                   min="0.1" max="1000" step="any" inputmode="decimal" placeholder="38"
                                   @if ($errors->has('actual_liters')) aria-invalid="true" aria-describedby="actual_liters-error" @endif>
                            @if ($errors->has('actual_liters'))
                                <p class="rd-field__error" id="actual_liters-error" role="alert">{{ $errors->first('actual_liters') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="actual_price">Цена топлива, ₽/л</label>
                            <input id="actual_price" type="number" name="actual_price" value="{{ $val('actual_price', '62') }}"
                                   min="1" max="1000" step="any" inputmode="decimal" placeholder="62"
                                   @if ($errors->has('actual_price')) aria-invalid="true" aria-describedby="actual_price-error" @endif>
                            @if ($errors->has('actual_price'))
                                <p class="rd-field__error" id="actual_price-error" role="alert">{{ $errors->first('actual_price') }}</p>
                            @endif
                        </div>
                    </div>

                    <p class="rd-field__hint">
                        Пробег — от одной заправки до следующей (по одометру), литры — сколько вошло в бак
                        на второй заправке. Расход = литры / пробег × 100.
                    </p>

                    <button type="submit" class="rd-btn rd-btn--primary rd-calc__submit">Рассчитать расход</button>

                    <p class="rd-calc__disclaimer">
                        Расчёт носит справочный характер и не является офертой: фактический расход зависит от
                        манеры езды, загрузки, погоды и состояния автомобиля.
                    </p>
                </form>
            </div>

            @if ($actual)
                @php
                    $num = fn (float $v): string => rtrim(rtrim(number_format($v, 2, ',', ''), '0'), ',');
                    $money = fn (float $v): string => number_format((float) round($v), 0, ',', ' ') . ' ₽';
                    $money2 = fn (float $v): string => number_format($v, 2, ',', ' ') . ' ₽';
                @endphp

                <section class="rd-static-page__card rd-calc-result" aria-labelledby="calc-result-title">
                    <h2 class="rd-calc-result__title" id="calc-result-title">Результат расчёта</h2>

                    <p class="rd-calc-result__range">
                        Фактический расход: <strong><span class="rd-calc-result__sum">{{ $num($actual->consumption) }} л/100 км</span></strong>
                        <span class="rd-calc-result__note">{{ $money2($actual->costPer100) }} на 100 км</span>
                    </p>

                    <dl class="rd-calc-result__rows">
                        <div class="rd-calc-result__row">
                            <dt>Пройденный путь</dt>
                            <dd>{{ $num($actual->distance) }} км</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Залито топлива</dt>
                            <dd>{{ $num($actual->liters) }} л</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Цена топлива</dt>
                            <dd>{{ $num($actual->price) }} ₽/л</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Стоимость заправки</dt>
                            <dd>{{ $money($actual->cost) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Цена одного километра</dt>
                            <dd>{{ $num($actual->costPerKm) }} ₽</dd>
                        </div>
                        <div class="rd-calc-result__row rd-calc-result__row--total">
                            <dt>Расход</dt>
                            <dd>{{ $num($actual->consumption) }} л/100 км</dd>
                        </div>
                    </dl>
                </section>
            @endif

            <div class="rd-static-page__card">
                <div class="rd-static-page__prose">
                    <h2>Как считается расход и стоимость поездки</h2>
                    <p><strong>Топливо на поездку</strong> = расход (л/100 км) / 100 × расстояние (км).
                        <strong>Стоимость поездки</strong> = литры × цена топлива, а <strong>цена километра</strong> —
                        стоимость, делённая на расстояние.</p>
                    <p><strong>Фактический расход</strong> по заправке считают от полного бака: заправьтесь
                        до отсечки, обнулите суточный одометр, проездите обычный маршрут и снова заправьтесь
                        до отсечки. Литры второй заправки, делённые на пройденный путь и умноженные на 100, —
                        это реальный расход в л/100 км. Так его проверяют после замены свечей, фильтров или
                        перехода на другое топливо.</p>
                    <p>Расход зависит от стиля езды, пробок, загрузки, давления в шинах, кондиционера и
                        сезона: зимой он обычно выше на 1–2 л/100 км. Для годовых затрат используйте
                        <a href="{{ route('calculators.ownership') }}">калькулятор стоимости владения</a>.</p>
                </div>
            </div>

            <div class="rd-static-page__card">
                <div class="rd-static-page__prose">
                    <h2>Частые вопросы</h2>
                    <details class="rd-calc-faq">
                        <summary>Сколько стоит 1 км на бензине?</summary>
                        <p>Разделите цену литра на расход в км/л: при расходе 8,5 л/100 км и цене 62 ₽/л
                            один километр стоит около 5,27 ₽. Калькулятор показывает это значение для поездки
                            и для фактического расхода.</p>
                    </details>
                    <details class="rd-calc-faq">
                        <summary>Почему фактический расход отличается от паспортного?</summary>
                        <p>Паспортный расход измерен в лаборатории на стенде: город, пробки, кондиционер,
                            загрузка, зимняя резина и стиль вождения добавляют 10–30 %. Проверить реальный
                            расход можно по заправке — как описано выше.</p>
                    </details>
                    <details class="rd-calc-faq">
                        <summary>Как перевести л/100 км в км/л?</summary>
                        <p>Разделите 100 на расход: 8,5 л/100 км — это 100 / 8,5 ≈ 11,8 км на литр.
                            Цена километра — цена литра, делённая на это число.</p>
                    </details>
                </div>
            </div>
        </article>
    </div>

    @push('head')
        <script type="application/ld+json">
            {!! json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'WebApplication',
                'name' => 'Калькулятор расхода топлива',
                'url' => route('calculators.fuel'),
                'applicationCategory' => 'UtilityApplication',
                'operatingSystem' => 'Any',
                'inLanguage' => 'ru',
                'description' => $seo['description'] ?? '',
                'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'RUB'],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
        </script>
        <script type="application/ld+json">
            {!! json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => [
                    [
                        '@type' => 'Question',
                        'name' => 'Сколько стоит 1 км на бензине?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Разделите цену литра на расход в км/л: при расходе 8,5 л/100 км и цене 62 ₽/л один километр стоит около 5,27 ₽.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Почему фактический расход отличается от паспортного?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Паспортный расход измерен на стенде; город, пробки, кондиционер, загрузка, зимняя резина и стиль вождения добавляют 10–30 %.',
                        ],
                    ],
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
        </script>
    @endpush
@endsection
