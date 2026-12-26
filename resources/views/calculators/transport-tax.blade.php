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
                <span aria-current="page">Транспортный налог</span>
            </nav>

            <header class="rd-static-page__head">
                <h1>Калькулятор транспортного налога</h1>
                <p class="rd-static-page__lead">
                    Расчёт налога на легковой автомобиль по ставке вашего региона за {{ $year }} год:
                    мощность, месяцы владения и повышающий коэффициент для дорогих автомобилей.
                </p>
            </header>

            <div class="rd-static-page__card">
                <form class="rd-calc" method="POST" action="{{ route('calculators.transport-tax') }}" aria-label="Калькулятор транспортного налога">
                    @csrf

                    <div class="rd-calc__grid">
                        <div class="rd-field">
                            <label for="region">Регион регистрации</label>
                            <select id="region" name="region" required
                                    @if ($errors->has('region')) aria-invalid="true" aria-describedby="region-error" @endif>
                                @foreach ($regions as $region)
                                    <option value="{{ $region['code'] }}" @selected($val('region', '77') === $region['code'])>{{ $region['name'] }}</option>
                                @endforeach
                            </select>
                            <p class="rd-field__hint">Ставка зависит от региона регистрации автомобиля, а не от места жительства владельца.</p>
                            @if ($errors->has('region'))
                                <p class="rd-field__error" id="region-error" role="alert">{{ $errors->first('region') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="power">Мощность двигателя, л. с.</label>
                            <input id="power" type="number" name="power" value="{{ $val('power') }}" min="1" max="2000"
                                   step="any" inputmode="decimal" placeholder="150"
                                   @if ($errors->has('power')) aria-invalid="true" aria-describedby="power-error" @endif>
                            <p class="rd-field__hint">По паспорту транспортного средства (ПТС). Если указаны кВт, переведите: 1 кВт = 1,35962 л. с.</p>
                            @if ($errors->has('power'))
                                <p class="rd-field__error" id="power-error" role="alert">{{ $errors->first('power') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="months">Полных месяцев владения в году</label>
                            <select id="months" name="months" required
                                    @if ($errors->has('months')) aria-invalid="true" aria-describedby="months-error" @endif>
                                @for ($month = 1; $month <= 12; $month++)
                                    <option value="{{ $month }}" @selected((int) $val('months', '12') === $month)>{{ $month }}</option>
                                @endfor
                            </select>
                            <p class="rd-field__hint">Месяц постановки на учёт считается полным; месяц снятия с учёта — тоже, кроме случая, когда снятие произошло до 15-го числа.</p>
                            @if ($errors->has('months'))
                                <p class="rd-field__error" id="months-error" role="alert">{{ $errors->first('months') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="multiplier">Повышающий коэффициент</label>
                            <select id="multiplier" name="multiplier" required
                                    @if ($errors->has('multiplier')) aria-invalid="true" aria-describedby="multiplier-error" @endif>
                                <option value="1" @selected($val('multiplier', '1') === '1')>Нет — обычный автомобиль</option>
                                <option value="3" @selected($val('multiplier') === '3')>Да — автомобиль из перечня Минпромторга</option>
                            </select>
                            <p class="rd-field__hint">Коэффициент 3 применяется к автомобилям средней стоимостью от 10 млн ₽: 10–15 млн — если с года выпуска прошло не более 10 лет, свыше 15 млн — не более 20 лет.</p>
                            @if ($errors->has('multiplier'))
                                <p class="rd-field__error" id="multiplier-error" role="alert">{{ $errors->first('multiplier') }}</p>
                            @endif
                        </div>
                    </div>

                    <button type="submit" class="rd-btn rd-btn--primary rd-calc__submit">Рассчитать</button>
                    <p class="rd-calc__disclaimer">
                        Расчёт носит справочный характер и не является офертой: ФНС считает налог по данным
                        о регистрации автомобиля, а льготы и местные особенности в калькуляторе не учитываются.
                    </p>
                </form>
            </div>

            @if ($result)
                @php
                    $money = fn (int $value): string => number_format($value, 0, ',', ' ') . ' ₽';
                    $num = fn (float $value): string => rtrim(rtrim(number_format($value, 2, ',', ''), '0'), ',');
                @endphp

                <section class="rd-static-page__card rd-calc-result" aria-labelledby="calc-result-title">
                    <h2 class="rd-calc-result__title" id="calc-result-title">Результат расчёта</h2>

                    <dl class="rd-calc-result__rows">
                        <div class="rd-calc-result__row">
                            <dt>Регион</dt>
                            <dd>{{ $result->regionName }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                Ставка
                                <span class="rd-calc-result__note">
                                    @if ($result->bandTo !== null)
                                        {{ $num($result->bandFrom) }}–{{ $num($result->bandTo) }} л. с.
                                    @else
                                        свыше {{ $num($result->bandFrom) }} л. с.
                                    @endif
                                </span>
                            </dt>
                            <dd>{{ $num($result->rate) }} ₽ за 1 л. с.</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Мощность двигателя</dt>
                            <dd>{{ $num($result->powerHp) }} л. с.</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                Месяцев владения
                                <span class="rd-calc-result__note">коэффициент {{ $num($result->monthsFactor) }}</span>
                            </dt>
                            <dd>{{ $result->months }} из 12</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Повышающий коэффициент</dt>
                            <dd>× {{ $num($result->multiplier) }}</dd>
                        </div>
                        <div class="rd-calc-result__row rd-calc-result__row--total">
                            <dt>Транспортный налог за {{ $year }} год</dt>
                            <dd>{{ $money($result->amount) }}</dd>
                        </div>
                    </dl>
                </section>
            @endif

            <div class="rd-static-page__card">
                <div class="rd-static-page__prose">
                    <h2>Как считается налог</h2>
                    <p>Налог равен произведению мощности двигателя в лошадиных силах на ставку региона
                        за 1 л. с., коэффициента владения (число полных месяцев / 12) и повышающего коэффициента
                        для дорогих автомобилей. Регионы вправе увеличивать базовые ставки НК РФ до десяти раз,
                        поэтому в Москве и Санкт-Петербурге налог в разы выше, чем в большинстве субъектов.</p>
                    <p><strong>Повышающий коэффициент 3</strong> применяется к легковым автомобилям средней
                        стоимостью от 10 млн ₽: от 10 до 15 млн ₽ — если с года выпуска прошло не более 10 лет,
                        свыше 15 млн ₽ — не более 20 лет. Перечень таких автомобилей ежегодно публикует
                        Минпромторг.</p>
                    <p><strong>Льготы не учитываются:</strong> региональные льготы для пенсионеров, многодетных
                        семей, владельцев машин до 70 л. с. и другие уменьшают налог по заявлению — уточняйте
                        их в своём регионе.</p>
                </div>
            </div>

            <div class="rd-static-page__card">
                <div class="rd-static-page__prose">
                    <h2>Частые вопросы</h2>
                    <details class="rd-calc-faq">
                        <summary>Почему налог в разных регионах отличается в разы?</summary>
                        <p>Транспортный налог — региональный: субъект РФ устанавливает свои ставки за 1 л. с.,
                            но не более чем в 10 раз выше или ниже базовых ставок НК РФ. В Москве и
                            Санкт-Петербурге ставки традиционно высокие, в ряде республик и дальневосточных
                            регионах — в несколько раз ниже.</p>
                    </details>
                    <details class="rd-calc-faq">
                        <summary>Что такое повышающий коэффициент ×3?</summary>
                        <p>Это надбавка к налогу для легковых автомобилей средней стоимостью от 10 млн ₽,
                            включённых в перечень Минпромторга. Для машин стоимостью 10–15 млн ₽ коэффициент
                            действует, пока с года выпуска не прошло 10 лет, для машин дороже 15 млн ₽ —
                        20 лет.</p>
                    </details>
                    <details class="rd-calc-faq">
                        <summary>Учитывает ли калькулятор льготы и особенности региона?</summary>
                        <p>Нет: расчёт показывает налог по базовой ставке региона для физического лица.
                            Льготы (пенсионеры, многодетные семьи, автомобили до 70 л. с. и другие) и особые
                            правила отдельных регионов — например, пониженные ставки для машин российского
                            производства — нужно уточнять в региональном законе.</p>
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
                'name' => 'Калькулятор транспортного налога',
                'url' => route('calculators.transport-tax'),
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
                        'name' => 'Почему налог в разных регионах отличается в разы?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Транспортный налог — региональный: субъект РФ устанавливает свои ставки за 1 л. с., но не более чем в 10 раз выше или ниже базовых ставок НК РФ.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Учитывает ли калькулятор льготы и особенности региона?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Нет: расчёт показывает налог по базовой ставке региона для физического лица, а льготы и особые правила уточняйте в региональном законе.',
                        ],
                    ],
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
        </script>
    @endpush
@endsection
