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
                <span aria-current="page">Стоимость ТО</span>
            </nav>

            <header class="rd-static-page__head">
                <h1>Калькулятор стоимости ТО</h1>
                <p class="rd-static-page__lead">
                    Сколько стоит обслуживание автомобиля: плановые ТО по интервалу, внеплановый ремонт
                    и расходники — расходы за год, за срок владения и на один километр.
                </p>
            </header>

            <div class="rd-static-page__card">
                <form class="rd-calc" method="POST" action="{{ route('calculators.service') }}" aria-label="Калькулятор стоимости ТО">
                    @csrf

                    <div class="rd-calc__grid rd-calc__grid--3">
                        <div class="rd-field">
                            <label for="interval">Интервал планового ТО, км</label>
                            <input id="interval" type="number" name="interval" value="{{ $val('interval', '15000') }}"
                                   min="1000" max="50000" step="1000" inputmode="numeric" placeholder="15000"
                                   @if ($errors->has('interval')) aria-invalid="true" aria-describedby="interval-error" @endif>
                            @if ($errors->has('interval'))
                                <p class="rd-field__error" id="interval-error" role="alert">{{ $errors->first('interval') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="service_cost">Стоимость одного ТО, ₽</label>
                            <input id="service_cost" type="number" name="service_cost" value="{{ $val('service_cost', '12000') }}"
                                   min="1000" max="1000000" step="500" inputmode="numeric" placeholder="12000"
                                   @if ($errors->has('service_cost')) aria-invalid="true" aria-describedby="service_cost-error" @endif>
                            @if ($errors->has('service_cost'))
                                <p class="rd-field__error" id="service_cost-error" role="alert">{{ $errors->first('service_cost') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="annual_km">Годовой пробег, км</label>
                            <input id="annual_km" type="number" name="annual_km" value="{{ $val('annual_km', '20000') }}"
                                   min="1000" max="200000" step="1000" inputmode="numeric" placeholder="20000"
                                   @if ($errors->has('annual_km')) aria-invalid="true" aria-describedby="annual_km-error" @endif>
                            @if ($errors->has('annual_km'))
                                <p class="rd-field__error" id="annual_km-error" role="alert">{{ $errors->first('annual_km') }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="rd-calc__grid">
                        <div class="rd-field">
                            <label for="years">Срок владения, лет</label>
                            <input id="years" type="number" name="years" value="{{ $val('years', '5') }}"
                                   min="1" max="20" step="1" inputmode="numeric" placeholder="5"
                                   @if ($errors->has('years')) aria-invalid="true" aria-describedby="years-error" @endif>
                            @if ($errors->has('years'))
                                <p class="rd-field__error" id="years-error" role="alert">{{ $errors->first('years') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="extra">Внеплановый ремонт и расходники, ₽/год</label>
                            <input id="extra" type="number" name="extra" value="{{ $val('extra', '10000') }}"
                                   min="0" max="5000000" step="1000" inputmode="numeric" placeholder="10000"
                                   @if ($errors->has('extra')) aria-invalid="true" aria-describedby="extra-error" @endif>
                            <p class="rd-field__hint">Колодки, щётки, лампы, мелкий ремонт сверх регламента.</p>
                            @if ($errors->has('extra'))
                                <p class="rd-field__error" id="extra-error" role="alert">{{ $errors->first('extra') }}</p>
                            @endif
                        </div>
                    </div>

                    <p class="rd-field__hint">
                        Интервал и стоимость ТО — из сервисной книжки и счёта официального дилера или
                        проверенного сервиса. Стоимость одного ТО берите среднюю за срок.
                    </p>

                    <button type="submit" class="rd-btn rd-btn--primary rd-calc__submit">Рассчитать</button>
                    <p class="rd-calc__disclaimer">
                        Расчёт носит справочный характер и не является офертой: цены на работы и запчасти
                        зависят от модели, региона и сервиса, а внеплановый ремонт предсказать нельзя.
                    </p>
                </form>
            </div>

            @if ($result)
                @php
                    $num = fn (float $v): string => rtrim(rtrim(number_format($v, 2, ',', ''), '0'), ',');
                    $money = fn (float $v): string => number_format((float) round($v), 0, ',', ' ') . ' ₽';
                @endphp

                <section class="rd-static-page__card rd-calc-result" aria-labelledby="calc-result-title">
                    <h2 class="rd-calc-result__title" id="calc-result-title">Результат расчёта</h2>

                    <p class="rd-calc-result__range">
                        Обслуживание: <strong><span class="rd-calc-result__sum">{{ $money($result->totalPerYear) }} в год</span></strong>
                        <span class="rd-calc-result__note">{{ $num($result->costPerKm) }} ₽ за километр · {{ $money($result->totalForTerm) }} за {{ $result->years }} {{ $result->years === 1 ? 'год' : ($result->years < 5 ? 'года' : 'лет') }}</span>
                    </p>

                    <dl class="rd-calc-result__rows">
                        <div class="rd-calc-result__row">
                            <dt>Интервал ТО</dt>
                            <dd>{{ number_format($result->intervalKm, 0, ',', ' ') }} км</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Стоимость одного ТО</dt>
                            <dd>{{ $money($result->serviceCost) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                ТО в год
                                <span class="rd-calc-result__note">{{ number_format($result->annualKm, 0, ',', ' ') }} км пробега / {{ number_format($result->intervalKm, 0, ',', ' ') }} км</span>
                            </dt>
                            <dd>{{ $num($result->servicesPerYear) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Плановые ТО за год</dt>
                            <dd>{{ $money($result->plannedPerYear) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Внеплановый ремонт за год</dt>
                            <dd>{{ $money($result->extraPerYear) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                За {{ $result->years }} {{ $result->years === 1 ? 'год' : ($result->years < 5 ? 'года' : 'лет') }}
                                <span class="rd-calc-result__note">{{ $num($result->servicesForTerm) }} ТО · плановые {{ $money($result->plannedForTerm) }}</span>
                            </dt>
                            <dd>{{ $money($result->totalForTerm) }}</dd>
                        </div>
                        <div class="rd-calc-result__row rd-calc-result__row--total">
                            <dt>Обслуживание за год</dt>
                            <dd>{{ $money($result->totalPerYear) }}</dd>
                        </div>
                    </dl>
                </section>
            @endif

            <div class="rd-static-page__card">
                <div class="rd-static-page__prose">
                    <h2>Как считается стоимость обслуживания</h2>
                    <p><strong>ТО в год</strong> = годовой пробег / интервал ТО. <strong>Плановые ТО за год</strong> =
                        число ТО × стоимость одного ТО. <strong>Обслуживание за год</strong> = плановые ТО +
                        внеплановый ремонт и расходники, а <strong>стоимость километра</strong> — годовая сумма,
                        делённая на пробег.</p>
                    <p>У официального дилера ТО дороже, но сохраняется гарантия; у независимого сервиса —
                        дешевле, но нужно следить за качеством запчастей. В расчёт полезно заложить
                        внеплановый ремонт: колодки, щётки, лампы и мелкие поломки за год обычно дают
                        заметную сумму сверх регламента.</p>
                    <p>Чтобы посчитать полную стоимость машины — с топливом, страховкой, налогом и потерей
                        стоимости, — используйте <a href="{{ route('calculators.ownership') }}">калькулятор
                        стоимости владения</a>.</p>
                </div>
            </div>

            <div class="rd-static-page__card">
                <div class="rd-static-page__prose">
                    <h2>Частые вопросы</h2>
                    <details class="rd-calc-faq">
                        <summary>Сколько стоит ТО в год?</summary>
                        <p>Зависит от интервала и цены нормо-часа. При интервале 15 000 км, стоимости ТО
                            12 000 ₽ и пробеге 20 000 км в год выходит примерно 16 000 ₽ плановых ТО и
                            26 000 ₽ с внеплановым ремонтом — это около 1,3 ₽ на километр.</p>
                    </details>
                    <details class="rd-calc-faq">
                        <summary>Что дешевле — официальный дилер или независимый сервис?</summary>
                        <p>У дилера ТО обычно дороже в 1,5–2 раза, зато сохраняется гарантия и есть история
                            обслуживания, которая пригодится при продаже. Вне гарантии многие выбирают
                            профильный независимый сервис — калькулятор помогает сравнить итоговые суммы за год.</p>
                    </details>
                    <details class="rd-calc-faq">
                        <summary>Как учесть внеплановый ремонт?</summary>
                        <p>Заложите среднюю сумму за год: колодки, щётки, лампы, мелкий ремонт. Для подержанного
                            автомобиля резерв обычно выше — 15–30 тыс. ₽ в год, для нового в гарантии можно
                            поставить 5–10 тыс. ₽.</p>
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
                'name' => 'Калькулятор стоимости ТО',
                'url' => route('calculators.service'),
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
                        'name' => 'Сколько стоит ТО в год?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'При интервале 15 000 км, стоимости ТО 12 000 ₽ и пробеге 20 000 км в год выходит примерно 16 000 ₽ плановых ТО и 26 000 ₽ с внеплановым ремонтом — около 1,3 ₽ на километр.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Что дешевле — официальный дилер или независимый сервис?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'У дилера ТО обычно дороже в 1,5–2 раза, зато сохраняется гарантия; вне гарантии многие выбирают профильный независимый сервис.',
                        ],
                    ],
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
        </script>
    @endpush
@endsection
