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
                <span aria-current="page">Окупаемость ГБО</span>
            </nav>

            <header class="rd-static-page__head">
                <h1>Калькулятор окупаемости ГБО</h1>
                <p class="rd-static-page__lead">
                    Выгодно ли ставить газобаллонное оборудование: экономия на километр, срок окупаемости
                    в месяцах и километрах и чистая выгода за срок владения.
                </p>
            </header>

            <div class="rd-static-page__card">
                <form class="rd-calc" method="POST" action="{{ route('calculators.gbo') }}" aria-label="Калькулятор окупаемости ГБО">
                    @csrf

                    <div class="rd-calc__grid rd-calc__grid--3">
                        <div class="rd-field">
                            <label for="petrol_consumption">Расход бензина, л/100 км</label>
                            <input id="petrol_consumption" type="number" name="petrol_consumption" value="{{ $val('petrol_consumption', '9') }}"
                                   min="1" max="60" step="any" inputmode="decimal" placeholder="9"
                                   @if ($errors->has('petrol_consumption')) aria-invalid="true" aria-describedby="petrol_consumption-error" @endif>
                            @if ($errors->has('petrol_consumption'))
                                <p class="rd-field__error" id="petrol_consumption-error" role="alert">{{ $errors->first('petrol_consumption') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="petrol_price">Цена бензина, ₽/л</label>
                            <input id="petrol_price" type="number" name="petrol_price" value="{{ $val('petrol_price', '62') }}"
                                   min="1" max="300" step="any" inputmode="decimal" placeholder="62"
                                   @if ($errors->has('petrol_price')) aria-invalid="true" aria-describedby="petrol_price-error" @endif>
                            @if ($errors->has('petrol_price'))
                                <p class="rd-field__error" id="petrol_price-error" role="alert">{{ $errors->first('petrol_price') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="gas_consumption">Расход газа, л/100 км</label>
                            <input id="gas_consumption" type="number" name="gas_consumption" value="{{ $val('gas_consumption', '11') }}"
                                   min="1" max="80" step="any" inputmode="decimal" placeholder="11"
                                   @if ($errors->has('gas_consumption')) aria-invalid="true" aria-describedby="gas_consumption-error" @endif>
                            @if ($errors->has('gas_consumption'))
                                <p class="rd-field__error" id="gas_consumption-error" role="alert">{{ $errors->first('gas_consumption') }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="rd-calc__grid rd-calc__grid--3">
                        <div class="rd-field">
                            <label for="gas_price">Цена газа, ₽/л</label>
                            <input id="gas_price" type="number" name="gas_price" value="{{ $val('gas_price', '28') }}"
                                   min="1" max="300" step="any" inputmode="decimal" placeholder="28"
                                   @if ($errors->has('gas_price')) aria-invalid="true" aria-describedby="gas_price-error" @endif>
                            @if ($errors->has('gas_price'))
                                <p class="rd-field__error" id="gas_price-error" role="alert">{{ $errors->first('gas_price') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="install_cost">Стоимость установки ГБО, ₽</label>
                            <input id="install_cost" type="number" name="install_cost" value="{{ $val('install_cost', '60000') }}"
                                   min="10000" max="1000000" step="1000" inputmode="numeric" placeholder="60000"
                                   @if ($errors->has('install_cost')) aria-invalid="true" aria-describedby="install_cost-error" @endif>
                            @if ($errors->has('install_cost'))
                                <p class="rd-field__error" id="install_cost-error" role="alert">{{ $errors->first('install_cost') }}</p>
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

                    <div class="rd-calc__grid">
                        <div class="rd-field">
                            <label for="service">Обслуживание ГБО, ₽/год</label>
                            <input id="service" type="number" name="service" value="{{ $val('service', '3000') }}"
                                   min="0" max="1000000" step="500" inputmode="numeric" placeholder="3000"
                                   @if ($errors->has('service')) aria-invalid="true" aria-describedby="service-error" @endif>
                            <p class="rd-field__hint">Замена фильтров, проверка и освидетельствование баллона — раз в год.</p>
                            @if ($errors->has('service'))
                                <p class="rd-field__error" id="service-error" role="alert">{{ $errors->first('service') }}</p>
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
                    </div>

                    <p class="rd-field__hint">
                        Расход газа обычно на 10–15 % выше бензинового: пропан-бутан — около 28 ₽/л,
                        метан измеряется в кубометрах. Стоимость установки — с регистрацией в ГИБДД.
                    </p>

                    <button type="submit" class="rd-btn rd-btn--primary rd-calc__submit">Рассчитать</button>
                    <p class="rd-calc__disclaimer">
                        Расчёт носит справочный характер и не является офертой: реальная экономия зависит от
                        цен на заправках, расхода газа, стоимости установки и обслуживания в вашем регионе.
                    </p>
                </form>
            </div>

            @if ($result)
                @php
                    $num = fn (float $v): string => rtrim(rtrim(number_format($v, 2, ',', ''), '0'), ',');
                    $money = fn (float $v): string => number_format((float) round($v), 0, ',', ' ') . ' ₽';
                    $signedMoney = fn (float $v): string => ($v > 0 ? '+' : ($v < 0 ? '−' : '')) . number_format(abs($v), 0, ',', ' ') . ' ₽';
                    $months = fn (float $v): string => number_format($v, 1, ',', ' ') . ' мес.';
                    $yearsText = fn (float $v): string => number_format($v / 12, 1, ',', ' ') . ' года';
                @endphp

                <section class="rd-static-page__card rd-calc-result" aria-labelledby="calc-result-title">
                    <h2 class="rd-calc-result__title" id="calc-result-title">Результат расчёта</h2>

                    @if ($result->verdict === 'fail')
                        <p class="rd-calc-result__verdict rd-calc-result__verdict--fail">
                            ГБО не окупится: газ на километр не дешевле бензина или обслуживание съедает всю
                            экономию. Экономия на 100 км — {{ $signedMoney($result->savingPer100) }}.
                        </p>
                    @elseif ($result->verdict === 'warn')
                        <p class="rd-calc-result__verdict rd-calc-result__verdict--warn">
                            Экономия есть, но окупаемость дольше {{ $num($maxPaybackMonths) }} мес.:
                            установка отобьётся только через {{ $months($result->paybackMonths) }}
                            (≈ {{ $yearsText($result->paybackMonths) }}) — за {{ $result->years }} лет владения
                            выгода отрицательная.
                        </p>
                    @else
                        <p class="rd-calc-result__verdict rd-calc-result__verdict--ok">
                            ГБО окупится: экономия {{ $num($result->savingPerKm) }} ₽ на километре, установка
                            отобьётся через {{ $months($result->paybackMonths) }} (≈ {{ $yearsText($result->paybackMonths) }}).
                        </p>
                    @endif

                    <dl class="rd-calc-result__rows">
                        <div class="rd-calc-result__row">
                            <dt>
                                Бензин на 100 км
                                <span class="rd-calc-result__note">{{ $num($result->consumptionPetrol) }} л × {{ $num($result->pricePetrol) }} ₽/л</span>
                            </dt>
                            <dd>{{ $money($result->petrolPer100) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                Газ на 100 км
                                <span class="rd-calc-result__note">{{ $num($result->consumptionGas) }} л × {{ $num($result->priceGas) }} ₽/л</span>
                            </dt>
                            <dd>{{ $money($result->gasPer100) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Экономия на 100 км</dt>
                            <dd>{{ $signedMoney($result->savingPer100) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Экономия на километр</dt>
                            <dd>{{ $num($result->savingPerKm) }} ₽</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Экономия за год</dt>
                            <dd>{{ $signedMoney($result->savingPerYear) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Обслуживание ГБО за год</dt>
                            <dd>{{ $money($result->servicePerYear) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Стоимость установки</dt>
                            <dd>{{ $money($result->installCost) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Пробег окупаемости</dt>
                            <dd>{{ $result->paybackKm !== null ? number_format($result->paybackKm, 0, ',', ' ') . ' км' : '—' }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Срок окупаемости</dt>
                            <dd>{{ $result->paybackMonths !== null ? $months($result->paybackMonths) : '—' }}</dd>
                        </div>
                        <div class="rd-calc-result__row rd-calc-result__row--total">
                            <dt>Чистая экономия за {{ $result->years }} лет</dt>
                            <dd>{{ $signedMoney($result->netSavingForTerm) }}</dd>
                        </div>
                    </dl>
                </section>
            @endif

            <div class="rd-static-page__card">
                <div class="rd-static-page__prose">
                    <h2>Как считается окупаемость ГБО</h2>
                    <p><strong>Экономия на 100 км</strong> = расход бензина × цена бензина − расход газа × цена
                        газа. <strong>Экономия за год</strong> = экономия на километр × годовой пробег −
                        обслуживание ГБО. <strong>Срок окупаемости</strong> = стоимость установки / годовая
                        экономия; <strong>пробег окупаемости</strong> = стоимость установки / экономия на километр.</p>
                    <p>Газ расходуется примерно на 10–15 % больше бензина, поэтому экономия получается меньше,
                        чем разница в цене литра. Зато на пропане машина едет мягче, а ресурс двигателя
                        обычно не страдает — при исправном оборудовании и своевременной регулировке.</p>
                    <p>Что ещё учесть: <strong>обслуживание</strong> (фильтры и освидетельствование баллона —
                        около 3–5 тыс. ₽ в год), <strong>регистрацию</strong> в ГИБДД, потерю части багажника
                        и запрет на въезд в подземные парковки. Если пробег меньше 10–15 тыс. км в год, ГБО
                        чаще всего не окупается.</p>
                </div>
            </div>

            <div class="rd-static-page__card">
                <div class="rd-static-page__prose">
                    <h2>Частые вопросы</h2>
                    <details class="rd-calc-faq">
                        <summary>За сколько километров окупается ГБО?</summary>
                        <p>Зависит от разницы цен на бензин и газ и от расхода. При бензине 62 ₽/л, пропане
                            28 ₽/л, расходе 9 и 11 л/100 км и установке 60 000 ₽ окупаемость — около 24 000 км,
                            то есть примерно 1,5–2 года при пробеге 15 000 км в год.</p>
                    </details>
                    <details class="rd-calc-faq">
                        <summary>На сколько растёт расход на газе?</summary>
                        <p>Пропан-бутановая смесь расходуется примерно на 10–15 % больше бензина, метан
                            измеряется в кубометрах и по объёму тоже больше. В калькуляторе расход газа вводится
                            отдельным полем — подставьте значение из своей практики.</p>
                    </details>
                    <details class="rd-calc-faq">
                        <summary>Что учесть перед установкой ГБО?</summary>
                        <p>Стоимость комплекта и работ с регистрацией, обслуживание (фильтры, освидетельствование
                            баллона), потерю багажника и запаски, а также ограничения — например, въезд в
                            подземные парковки. Сравните годовую экономию с этими расходами в калькуляторе.</p>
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
                'name' => 'Калькулятор окупаемости ГБО',
                'url' => route('calculators.gbo'),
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
                        'name' => 'За сколько километров окупается ГБО?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Зависит от разницы цен на бензин и газ и от расхода: при бензине 62 ₽/л, пропане 28 ₽/л, расходе 9 и 11 л/100 км и установке 60 000 ₽ окупаемость — около 24 000 км.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'На сколько растёт расход на газе?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Пропан-бутановая смесь расходуется примерно на 10–15 % больше бензина; в калькуляторе расход газа вводится отдельным полем.',
                        ],
                    ],
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
        </script>
    @endpush
@endsection
