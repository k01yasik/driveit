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
                <span aria-current="page">Стоимость владения</span>
            </nav>

            <header class="rd-static-page__head">
                <h1>Калькулятор стоимости владения автомобилем</h1>
                <p class="rd-static-page__lead">
                    Сколько на самом деле стоит машина: топливо, страховка, ТО и ремонт, налог, шины и мойка
                    плюс потеря стоимости — расходы за год, за весь срок владения и на один километр.
                </p>
            </header>

            <div class="rd-static-page__card">
                <form class="rd-calc" method="POST" action="{{ route('calculators.ownership') }}" aria-label="Калькулятор стоимости владения">
                    @csrf

                    <div class="rd-calc__grid rd-calc__grid--3">
                        <div class="rd-field">
                            <label for="price">Цена автомобиля, ₽</label>
                            <input id="price" type="number" name="price" value="{{ $val('price', '2000000') }}"
                                   min="100000" max="100000000" step="1000" inputmode="numeric" placeholder="2000000"
                                   @if ($errors->has('price')) aria-invalid="true" aria-describedby="price-error" @endif>
                            @if ($errors->has('price'))
                                <p class="rd-field__error" id="price-error" role="alert">{{ $errors->first('price') }}</p>
                            @endif
                        </div>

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
                            <label for="annual_km">Годовой пробег, км</label>
                            <input id="annual_km" type="number" name="annual_km" value="{{ $val('annual_km', '15000') }}"
                                   min="1000" max="200000" step="1000" inputmode="numeric" placeholder="15000"
                                   @if ($errors->has('annual_km')) aria-invalid="true" aria-describedby="annual_km-error" @endif>
                            @if ($errors->has('annual_km'))
                                <p class="rd-field__error" id="annual_km-error" role="alert">{{ $errors->first('annual_km') }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="rd-calc__grid rd-calc__grid--3">
                        <div class="rd-field">
                            <label for="consumption">Расход топлива, л/100 км</label>
                            <input id="consumption" type="number" name="consumption" value="{{ $val('consumption', '8.5') }}"
                                   min="0.1" max="100" step="any" inputmode="decimal" placeholder="8.5"
                                   @if ($errors->has('consumption')) aria-invalid="true" aria-describedby="consumption-error" @endif>
                            @if ($errors->has('consumption'))
                                <p class="rd-field__error" id="consumption-error" role="alert">{{ $errors->first('consumption') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="fuel_price">Цена топлива, ₽/л</label>
                            <input id="fuel_price" type="number" name="fuel_price" value="{{ $val('fuel_price', '62') }}"
                                   min="1" max="1000" step="any" inputmode="decimal" placeholder="62"
                                   @if ($errors->has('fuel_price')) aria-invalid="true" aria-describedby="fuel_price-error" @endif>
                            @if ($errors->has('fuel_price'))
                                <p class="rd-field__error" id="fuel_price-error" role="alert">{{ $errors->first('fuel_price') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="residual">Остаточная стоимость, % от цены</label>
                            <input id="residual" type="number" name="residual" value="{{ $val('residual', '45') }}"
                                   min="0" max="100" step="any" inputmode="decimal" placeholder="45"
                                   @if ($errors->has('residual')) aria-invalid="true" aria-describedby="residual-error" @endif>
                            <p class="rd-field__hint">За сколько продадите машину в конце срока — в процентах от цены покупки.</p>
                            @if ($errors->has('residual'))
                                <p class="rd-field__error" id="residual-error" role="alert">{{ $errors->first('residual') }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="rd-calc__grid rd-calc__grid--3">
                        <div class="rd-field">
                            <label for="insurance">Страховка (ОСАГО и КАСКО), ₽/год</label>
                            <input id="insurance" type="number" name="insurance" value="{{ $val('insurance', '60000') }}"
                                   min="0" max="5000000" step="1000" inputmode="numeric" placeholder="60000"
                                   @if ($errors->has('insurance')) aria-invalid="true" aria-describedby="insurance-error" @endif>
                            @if ($errors->has('insurance'))
                                <p class="rd-field__error" id="insurance-error" role="alert">{{ $errors->first('insurance') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="service">ТО и ремонт, ₽/год</label>
                            <input id="service" type="number" name="service" value="{{ $val('service', '40000') }}"
                                   min="0" max="5000000" step="1000" inputmode="numeric" placeholder="40000"
                                   @if ($errors->has('service')) aria-invalid="true" aria-describedby="service-error" @endif>
                            @if ($errors->has('service'))
                                <p class="rd-field__error" id="service-error" role="alert">{{ $errors->first('service') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="other">Прочие расходы, ₽/год</label>
                            <input id="other" type="number" name="other" value="{{ $val('other', '25000') }}"
                                   min="0" max="5000000" step="1000" inputmode="numeric" placeholder="25000"
                                   @if ($errors->has('other')) aria-invalid="true" aria-describedby="other-error" @endif>
                            <p class="rd-field__hint">Транспортный налог, шины, мойка, парковка.</p>
                            @if ($errors->has('other'))
                                <p class="rd-field__error" id="other-error" role="alert">{{ $errors->first('other') }}</p>
                            @endif
                        </div>
                    </div>

                    <button type="submit" class="rd-btn rd-btn--primary rd-calc__submit">Рассчитать</button>
                    <p class="rd-calc__disclaimer">
                        Расчёт носит справочный характер и не является офертой: реальные расходы зависят от
                        цен в вашем регионе, состояния автомобиля, страховой истории и рыночной цены продажи.
                    </p>
                </form>
            </div>

            @if ($result)
                @php
                    $num = fn (float $v): string => rtrim(rtrim(number_format($v, 2, ',', ''), '0'), ',');
                    $money = fn (float $v): string => number_format((float) round($v), 0, ',', ' ') . ' ₽';
                    $percent = fn (float $v): string => number_format($v, 2, ',', '') . ' %';
                @endphp

                <section class="rd-static-page__card rd-calc-result" aria-labelledby="calc-result-title">
                    <h2 class="rd-calc-result__title" id="calc-result-title">Результат расчёта</h2>

                    <p class="rd-calc-result__range">
                        Стоимость владения: <strong><span class="rd-calc-result__sum">{{ $money($result->totalPerYear) }} в год</span></strong>
                        <span class="rd-calc-result__note">{{ $num($result->costPerKm) }} ₽ за километр · {{ $money($result->totalForTerm) }} за {{ $result->years }} {{ $result->years === 1 ? 'год' : ($result->years < 5 ? 'года' : 'лет') }}</span>
                    </p>

                    <dl class="rd-calc-result__rows">
                        <div class="rd-calc-result__row">
                            <dt>
                                Цена автомобиля
                                <span class="rd-calc-result__note">{{ $result->years }} {{ $result->years === 1 ? 'год' : ($result->years < 5 ? 'года' : 'лет') }} · {{ number_format($result->annualKm, 0, ',', ' ') }} км в год · {{ number_format($result->totalKm, 0, ',', ' ') }} км за срок</span>
                            </dt>
                            <dd>{{ $money($result->price) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                Топливо
                                <span class="rd-calc-result__note">{{ $num($result->consumption) }} л/100 км × {{ $num($result->fuelPrice) }} ₽/л</span>
                            </dt>
                            <dd>{{ $money($result->fuelPerYear) }} · {{ $percent($result->fuelShare) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Страховка</dt>
                            <dd>{{ $money($result->insurancePerYear) }} · {{ $percent($result->insuranceShare) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>ТО и ремонт</dt>
                            <dd>{{ $money($result->servicePerYear) }} · {{ $percent($result->serviceShare) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Прочие расходы</dt>
                            <dd>{{ $money($result->otherPerYear) }} · {{ $percent($result->otherShare) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                Эксплуатационные расходы за год
                                <span class="rd-calc-result__note">без потери стоимости</span>
                            </dt>
                            <dd>{{ $money($result->runningPerYear) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                Амортизация
                                <span class="rd-calc-result__note">цена минус остаточная стоимость {{ $money($result->residualValue) }}</span>
                            </dt>
                            <dd>{{ $money($result->depreciationPerYear) }} · {{ $percent($result->depreciationShare) }}</dd>
                        </div>
                        <div class="rd-calc-result__row rd-calc-result__row--total">
                            <dt>Стоимость владения за год</dt>
                            <dd>{{ $money($result->totalPerYear) }}</dd>
                        </div>
                        <div class="rd-calc-result__row rd-calc-result__row--grand">
                            <dt>За весь срок владения</dt>
                            <dd>{{ $money($result->totalForTerm) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                Стоимость километра
                                <span class="rd-calc-result__note">без амортизации — {{ $num($result->runningCostPerKm) }} ₽/км</span>
                            </dt>
                            <dd>{{ $num($result->costPerKm) }} ₽</dd>
                        </div>
                    </dl>
                </section>
            @endif

            <div class="rd-static-page__card">
                <div class="rd-static-page__prose">
                    <h2>Что входит в стоимость владения</h2>
                    <p><strong>Топливо</strong> = годовой пробег / 100 × расход × цена литра.
                        <strong>Эксплуатационные расходы</strong> — топливо, страховка (ОСАГО и КАСКО), ТО и ремонт,
                        налог, шины, мойка и парковка.</p>
                    <p><strong>Амортизация</strong> — самая крупная статья: машина дешевеет на разницу между ценой
                        покупки и ценой продажи. В калькуляторе она равна (цена − остаточная стоимость) / срок
                        владения. Если продать автомобиль за ту же цену, амортизации нет.</p>
                    <p><strong>Стоимость владения за год</strong> = эксплуатационные расходы + амортизация.
                        <strong>Стоимость километра</strong> = все расходы за срок / общий пробег; без амортизации
                        километр стоит заметно дешевле — эта цифра полезна для сравнения с такси и каршерингом.</p>
                </div>
            </div>

            <div class="rd-static-page__card">
                <div class="rd-static-page__prose">
                    <h2>Частые вопросы</h2>
                    <details class="rd-calc-faq">
                        <summary>Почему амортизация — самая большая часть расходов?</summary>
                        <p>Новый автомобиль за первые 3–5 лет теряет 40–60 % цены. Даже если ездить мало,
                            потеря стоимости на год может превышать расходы на топливо и страховку вместе.
                            Поэтому при сравнении машин смотрите не только на цену покупки, но и на остаточную
                            стоимость.</p>
                    </details>
                    <details class="rd-calc-faq">
                        <summary>Как посчитать стоимость километра без амортизации?</summary>
                        <p>Разделите эксплуатационные расходы за год на годовой пробег. В результате расчёта эта
                            цифра показана в строке «Стоимость километра» — она удобна, чтобы сравнить поездки на
                            своей машине с такси или каршерингом.</p>
                    </details>
                    <details class="rd-calc-faq">
                        <summary>Что учесть в прочих расходах?</summary>
                        <p>Транспортный налог (его можно посчитать в <a href="{{ route('calculators.transport-tax') }}">калькуляторе
                            транспортного налога</a>), второй комплект шин и сезонный шиномонтаж, мойку, платную
                            парковку и платные дороги.</p>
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
                'name' => 'Калькулятор стоимости владения автомобилем',
                'url' => route('calculators.ownership'),
                'applicationCategory' => 'FinanceApplication',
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
                        'name' => 'Почему амортизация — самая большая часть расходов?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Новый автомобиль за первые 3–5 лет теряет 40–60 % цены; потеря стоимости за год может превышать расходы на топливо и страховку вместе.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Как посчитать стоимость километра без амортизации?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Разделите эксплуатационные расходы за год на годовой пробег — эта цифра показана в результате в строке «Стоимость километра».',
                        ],
                    ],
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
        </script>
    @endpush
@endsection
