@extends('layouts.rd', ['hideHero' => true])

@section('content')
    @php
        $val = fn (string $key, string $default = ''): string => (string) ($input[$key] ?? $default);
        $shortTerritory = function (string $name): string {
            if (mb_strlen($name) <= 34) {
                return $name;
            }
            $cut = mb_substr($name, 0, 34);
            $comma = mb_strrpos($cut, ',');
            if ($comma !== false) {
                $cut = mb_substr($cut, 0, $comma);
            }
            return rtrim($cut) . '…';
        };
        $defaultTerritory = '';
        foreach ($territories as $ri => $region) {
            foreach ($region['territories'] as $ti => $territory) {
                if ($region['region'] === 'Москва' && $territory['name'] === 'Москва') {
                    $defaultTerritory = $ri . ':' . $ti;
                }
            }
        }
    @endphp

    <div class="rd-container">
        <article class="rd-static-page">
            <nav class="rd-friends-crumbs" aria-label="Навигация">
                <a href="{{ route('page.home') }}">Главная</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('calculators.index') }}">Калькуляторы</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">ОСАГО</span>
            </nav>

            <header class="rd-static-page__head">
                <h1>Калькулятор ОСАГО</h1>
                <p class="rd-static-page__lead">
                    Ориентировочная стоимость полиса для легкового автомобиля категории B по тарифам
                    Банка России 2026 года: территория, КБМ, возраст и стаж водителя, мощность и сезон.
                </p>
            </header>

            <div class="rd-static-page__card">
                <form class="rd-calc" method="POST" action="{{ route('calculators.osago') }}" aria-label="Калькулятор ОСАГО">
                    @csrf

                    <div class="rd-calc__grid">
                        <div class="rd-field">
                            <label for="territory">Территория преимущественного использования</label>
                            <select id="territory" name="territory" required
                                    @if ($errors->has('territory')) aria-invalid="true" aria-describedby="territory-error" @endif>
                                @foreach ($territories as $ri => $region)
                                    <optgroup label="{{ $region['region'] }}">
                                        @foreach ($region['territories'] as $ti => $territory)
                                            <option value="{{ $ri }}:{{ $ti }}" title="{{ $territory['name'] }}" @selected($val('territory', $defaultTerritory) === $ri . ':' . $ti)>{{ $shortTerritory($territory['name']) }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            <p class="rd-field__hint">Для физлица — место жительства собственника по ПТС или свидетельству о регистрации. Если вашего города нет в списке, выберите «прочие города и населенные пункты» своего региона — коэффициент для них единый.</p>
                            @if ($errors->has('territory'))
                                <p class="rd-field__error" id="territory-error" role="alert">{{ $errors->first('territory') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="restricted">Кто допущен к управлению</label>
                            <select id="restricted" name="restricted" required
                                    @if ($errors->has('restricted')) aria-invalid="true" aria-describedby="restricted-error" @endif>
                                <option value="1" @selected($val('restricted', '1') === '1')>Да — вписаны конкретные водители</option>
                                <option value="0" @selected($val('restricted') === '0')>Нет — без ограничений (мультидрайв)</option>
                            </select>
                            <p class="rd-field__hint">Без ограничений коэффициент КО — 3,16, зато не учитываются возраст и стаж водителей.</p>
                            @if ($errors->has('restricted'))
                                <p class="rd-field__error" id="restricted-error" role="alert">{{ $errors->first('restricted') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="age_band">Возраст водителя</label>
                            <select id="age_band" name="age_band"
                                    @if ($errors->has('age_band')) aria-invalid="true" aria-describedby="age_band-error" @endif>
                                @foreach ($ageBands as $index => $label)
                                    <option value="{{ $index }}" @selected((int) $val('age_band', '4') === $index)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <p class="rd-field__hint">Учитывается, только если вписаны конкретные водители. При нескольких водителях берётся наибольший КВС.</p>
                            @if ($errors->has('age_band'))
                                <p class="rd-field__error" id="age_band-error" role="alert">{{ $errors->first('age_band') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="exp_band">Стаж вождения</label>
                            <select id="exp_band" name="exp_band"
                                    @if ($errors->has('exp_band')) aria-invalid="true" aria-describedby="exp_band-error" @endif>
                                @foreach ($expBands as $index => $label)
                                    <option value="{{ $index }}" @selected((int) $val('exp_band', '6') === $index)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <p class="rd-field__hint">Стаж по категории «B» с даты получения водительского удостоверения.</p>
                            @if ($errors->has('exp_band'))
                                <p class="rd-field__error" id="exp_band-error" role="alert">{{ $errors->first('exp_band') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="kbm_class">Класс КБМ (бонус-малус)</label>
                            <select id="kbm_class" name="kbm_class" required
                                    @if ($errors->has('kbm_class')) aria-invalid="true" aria-describedby="kbm_class-error" @endif>
                                @foreach ($kbm as $class => $coefficient)
                                    <option value="{{ $class }}" @selected($val('kbm_class', '3') === (string) $class)>Класс {{ $class }} — КБМ {{ number_format((float) $coefficient, 2, ',', '') }}</option>
                                @endforeach
                            </select>
                            <p class="rd-field__hint">Водителю без страховой истории присваивается 3-й класс (КБМ 1,17). Свой класс можно посмотреть в личном кабинете на сайте АИС страхования или на Госуслугах.</p>
                            @if ($errors->has('kbm_class'))
                                <p class="rd-field__error" id="kbm_class-error" role="alert">{{ $errors->first('kbm_class') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="power">Мощность двигателя, л. с.</label>
                            <input id="power" type="number" name="power" value="{{ $val('power') }}" min="1" max="2000"
                                   step="any" inputmode="decimal" placeholder="150"
                                   @if ($errors->has('power')) aria-invalid="true" aria-describedby="power-error" @endif>
                            <p class="rd-field__hint">Если в ПТС указаны кВт, переведите: 1 кВт = 1,35962 л. с.</p>
                            @if ($errors->has('power'))
                                <p class="rd-field__error" id="power-error" role="alert">{{ $errors->first('power') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="season">Сезонное использование</label>
                            <select id="season" name="season"
                                    @if ($errors->has('season')) aria-invalid="true" aria-describedby="season-error" @endif>
                                @foreach ($seasons as $months => $label)
                                    <option value="{{ $months }}" @selected($val('season', '') === (string) $months)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <p class="rd-field__hint">Для круглогодового полиса коэффициент КС равен 1; для сезонного — от 0,5 до 0,95.</p>
                            @if ($errors->has('season'))
                                <p class="rd-field__error" id="season-error" role="alert">{{ $errors->first('season') }}</p>
                            @endif
                        </div>
                    </div>

                    <button type="submit" class="rd-btn rd-btn--primary rd-calc__submit">Рассчитать</button>
                    <p class="rd-calc__disclaimer">
                        Расчёт носит справочный характер и не является офертой: страховщик сам устанавливает
                        базовый тариф внутри коридора {{ number_format((int) $base['min'], 0, ',', ' ') }}–{{ number_format((int) $base['max'], 0, ',', ' ') }} ₽
                        и может учитывать собственные скидки.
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

                    <p class="rd-calc-result__range">
                        Стоимость полиса: <strong>от <span class="rd-calc-result__sum">{{ $money($result->min) }}</span> до <span class="rd-calc-result__sum">{{ $money($result->max) }}</span></strong>
                    </p>

                    <dl class="rd-calc-result__rows">
                        <div class="rd-calc-result__row">
                            <dt>Территория</dt>
                            <dd>{{ $result->regionName }}{{ $result->territoryName !== $result->regionName ? ' — ' . $result->territoryName : '' }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                Базовый тариф (ТБ)
                                <span class="rd-calc-result__note">коридор для физлиц, категории B и BE</span>
                            </dt>
                            <dd>{{ $money($result->baseMin) }} – {{ $money($result->baseMax) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                КТ — территория
                            </dt>
                            <dd>{{ $num($result->kt) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                КБМ — класс {{ $result->kbmClass }}
                                @if (! $result->restricted)
                                    <span class="rd-calc-result__note">без ограничений — 3-й класс</span>
                                @endif
                            </dt>
                            <dd>{{ $num($result->kbm) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                КВС — возраст и стаж
                                @if (! $result->kvsApplied)
                                    <span class="rd-calc-result__note">при мультидрайве не применяется</span>
                                @endif
                            </dt>
                            <dd>{{ $result->kvsApplied ? $num($result->kvs) : 'не применяется' }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                КО — ограничение числа водителей
                            </dt>
                            <dd>{{ $num($result->ko) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>КМ — мощность двигателя</dt>
                            <dd>{{ $num($result->km) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>КС — сезонное использование</dt>
                            <dd>{{ $num($result->ks) }}</dd>
                        </div>
                        <div class="rd-calc-result__row rd-calc-result__row--total">
                            <dt>Итого</dt>
                            <dd><span class="rd-calc-result__sum">{{ $money($result->min) }}</span> – <span class="rd-calc-result__sum">{{ $money($result->max) }}</span></dd>
                        </div>
                    </dl>
                </section>
            @endif

            <div class="rd-static-page__card">
                <div class="rd-static-page__prose">
                    <h2>Из чего складывается цена полиса</h2>
                    <p>Стоимость равна базовому тарифу, умноженному на коэффициенты:
                        <strong>Т = ТБ × КТ × КБМ × КВС × КО × КМ × КС</strong>. Базовый тариф для легковых
                        автомобилей категории B (собственник — физлицо) с 2026 года составляет 1 399–8 665 ₽ —
                        точное значение внутри этого коридора страховщик выбирает по своей методике, поэтому
                        результат показан диапазоном.</p>
                    <p><strong>КТ</strong> зависит от территории преимущественного использования — для
                        физлица это место жительства собственника. <strong>КБМ</strong> — класс за безаварийную
                        езду: водителю без истории присваивается 3-й класс с коэффициентом 1,17, за каждый
                        год без выплат класс растёт, а лучший 13-й класс даёт 0,46.</p>
                    <p><strong>КВС</strong> зависит от возраста и стажа водителя и применяется только к полисам
                        с ограниченным кругом водителей. <strong>КО</strong> для полиса без ограничений —
                        3,16. <strong>КМ</strong> зависит от мощности (0,6 для машин до 50 л. с. и 1,6 для
                        машин свыше 150 л. с.), <strong>КС</strong> — от сезонного использования.</p>
                </div>
            </div>

            <div class="rd-static-page__card">
                <div class="rd-static-page__prose">
                    <h2>Частые вопросы</h2>
                    <details class="rd-calc-faq">
                        <summary>Почему показывается диапазон, а не одна сумма?</summary>
                        <p>Банк России задаёт коридор базового тарифа (ТБ) — 1 399–8 665 ₽ для физлиц на
                            легковых автомобилях. Конкретное значение внутри коридора страховщик устанавливает
                            по своей методике, а коэффициенты КТ, КБМ, КВС, КО, КМ и КС одинаковы для всех
                            страховых компаний. Поэтому минимальная и максимальная суммы отличаются в
                            6,2 раза.</p>
                    </details>
                    <details class="rd-calc-faq">
                        <summary>Где узнать свой класс КБМ?</summary>
                        <p>Класс КБМ пересчитывается ежегодно 1 апреля по данным АИС страхования. Посмотреть
                            свой класс можно в личном кабинете на сайте АИС страхования, на Госуслугах или
                            у страховщика. Если сведений о водителе нет, присваивается 3-й класс с
                            коэффициентом 1,17.</p>
                    </details>
                    <details class="rd-calc-faq">
                        <summary>Что выгоднее: ограниченный список водителей или мультидрайв?</summary>
                        <p>Полис без ограничений использует КО 3,16, но не учитывает возраст и стаж водителей
                            (КВС) и берёт КБМ 3-го класса. Ограниченный полис дешевле для опытных водителей и
                            дороже для молодых: сравните оба варианта в калькуляторе.</p>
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
                'name' => 'Калькулятор ОСАГО',
                'url' => route('calculators.osago'),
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
                        'name' => 'Почему показывается диапазон, а не одна сумма?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Банк России задаёт коридор базового тарифа — 1 399–8 665 ₽ для физлиц на легковых автомобилях. Конкретное значение внутри коридора страховщик устанавливает по своей методике, а остальные коэффициенты одинаковы для всех страховых компаний.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Где узнать свой класс КБМ?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Класс КБМ пересчитывается ежегодно 1 апреля по данным АИС страхования; посмотреть его можно в личном кабинете на сайте АИС страхования, на Госуслугах или у страховщика. Без истории водителю присваивается 3-й класс с коэффициентом 1,17.',
                        ],
                    ],
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
        </script>
    @endpush
@endsection
