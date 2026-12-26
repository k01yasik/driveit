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
                <span aria-current="page">Растаможка</span>
            </nav>

            <header class="rd-static-page__head">
                <h1>Калькулятор растаможки авто</h1>
                <p class="rd-static-page__lead">
                    Пошлина, акциз, НДС, сбор за таможенные операции и утильсбор при ввозе легкового автомобиля.
                    Ставки 2026 года.
                </p>
            </header>

            <div class="rd-static-page__card">
                <form class="rd-calc" method="POST" action="{{ route('calculators.customs') }}" aria-label="Калькулятор растаможки">
                    @csrf

                    <div class="rd-calc__grid">
                        <div class="rd-field">
                            <label for="importer">Кто ввозит</label>
                            <select id="importer" name="importer" required
                                    @if ($errors->has('importer')) aria-invalid="true" aria-describedby="importer-error" @endif>
                                <option value="personal" @selected($val('importer', 'personal') === 'personal')>Физлицо, для личного пользования</option>
                                <option value="commercial" @selected($val('importer') === 'commercial')>Коммерческий ввоз</option>
                            </select>
                            <p class="rd-field__hint">Коммерческий ввоз — юрлицо, ИП или физлицо на перепродажу.</p>
                            @if ($errors->has('importer'))
                                <p class="rd-field__error" id="importer-error" role="alert">{{ $errors->first('importer') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="engine">Тип двигателя</label>
                            <select id="engine" name="engine" required
                                    @if ($errors->has('engine')) aria-invalid="true" aria-describedby="engine-error" @endif>
                                <option value="petrol" @selected($val('engine', 'petrol') === 'petrol')>Бензин</option>
                                <option value="diesel" @selected($val('engine') === 'diesel')>Дизель</option>
                                <option value="ev" @selected($val('engine') === 'ev')>Электро / послед. гибрид</option>
                            </select>
                            <p class="rd-field__hint">Параллельный гибрид считайте как бензин или дизель, электромобиль и последовательный гибрид — как «электро».</p>
                            @if ($errors->has('engine'))
                                <p class="rd-field__error" id="engine-error" role="alert">{{ $errors->first('engine') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="age">Возраст автомобиля</label>
                            <select id="age" name="age" required
                                    @if ($errors->has('age')) aria-invalid="true" aria-describedby="age-error" @endif>
                                <option value="lt3" @selected($val('age', 'lt3') === 'lt3')>До 3 лет</option>
                                <option value="3to5" @selected($val('age') === '3to5')>От 3 до 5 лет</option>
                                <option value="5to7" @selected($val('age') === '5to7')>От 5 до 7 лет</option>
                                <option value="gt7" @selected($val('age') === 'gt7')>Старше 7 лет</option>
                            </select>
                            @if ($errors->has('age'))
                                <p class="rd-field__error" id="age-error" role="alert">{{ $errors->first('age') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="volume">Объём двигателя, см³</label>
                            <input id="volume" type="number" name="volume" value="{{ $val('volume') }}" min="1" max="10000"
                                   step="1" inputmode="numeric" placeholder="1998"
                                   @if ($errors->has('volume')) aria-invalid="true" aria-describedby="volume-error" @endif>
                            <p class="rd-field__hint">Для электромобиля и последовательного гибрида оставьте пустым.</p>
                            @if ($errors->has('volume'))
                                <p class="rd-field__error" id="volume-error" role="alert">{{ $errors->first('volume') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="power">Мощность</label>
                            <div class="rd-calc__pair">
                                <input id="power" type="number" name="power" value="{{ $val('power') }}" min="1" max="5000"
                                       step="any" inputmode="decimal" placeholder="150"
                                       @if ($errors->has('power')) aria-invalid="true" aria-describedby="power-error" @endif>
                                <select id="power_unit" name="power_unit" aria-label="Единица мощности">
                                    <option value="hp" @selected($val('power_unit', 'hp') === 'hp')>л. с.</option>
                                    <option value="kw" @selected($val('power_unit') === 'kw')>кВт</option>
                                </select>
                            </div>
                            <p class="rd-field__hint">Для электромобиля — 30-минутная мощность электромотора из ПТС или СБКТС.</p>
                            @if ($errors->has('power') || $errors->has('power_unit'))
                                <p class="rd-field__error" id="power-error" role="alert">{{ $errors->first('power') ?: $errors->first('power_unit') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="price">Стоимость автомобиля</label>
                            <div class="rd-calc__pair">
                                <input id="price" type="number" name="price" value="{{ $val('price') }}" min="1"
                                       step="any" inputmode="decimal" placeholder="20000"
                                       @if ($errors->has('price')) aria-invalid="true" aria-describedby="price-error" @endif>
                                <select id="currency" name="currency" aria-label="Валюта стоимости">
                                    <option value="RUB" @selected($val('currency', 'RUB') === 'RUB')>₽</option>
                                    <option value="EUR" @selected($val('currency') === 'EUR')>€</option>
                                    <option value="USD" @selected($val('currency') === 'USD')>$</option>
                                    <option value="CNY" @selected($val('currency') === 'CNY')>¥</option>
                                </select>
                            </div>
                            <p class="rd-field__hint">Таможенная стоимость: цена машины и расходы до границы.</p>
                            @if ($errors->has('price') || $errors->has('currency'))
                                <p class="rd-field__error" id="price-error" role="alert">{{ $errors->first('price') ?: $errors->first('currency') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="rate">Курс валюты, ₽ за 1 единицу</label>
                            <input id="rate" type="number" name="rate" value="{{ $val('rate') }}" min="0.0001"
                                   step="any" inputmode="decimal" placeholder="90"
                                   @if ($errors->has('rate')) aria-invalid="true" aria-describedby="rate-error" @endif>
                            <p class="rd-field__hint">Курс ЦБ на дату расчёта. Для рублей не нужен.</p>
                            @if ($errors->has('rate'))
                                <p class="rd-field__error" id="rate-error" role="alert">{{ $errors->first('rate') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="eur_rate">Курс евро, ₽ за 1 €</label>
                            <input id="eur_rate" type="number" name="eur_rate" value="{{ $val('eur_rate') }}" min="0.0001"
                                   step="any" inputmode="decimal" placeholder="90"
                                   @if ($errors->has('eur_rate')) aria-invalid="true" aria-describedby="eur_rate-error" @endif>
                            <p class="rd-field__hint">Нужен, если цена не в евро: пороги пошлины считаются в евро.</p>
                            @if ($errors->has('eur_rate'))
                                <p class="rd-field__error" id="eur_rate-error" role="alert">{{ $errors->first('eur_rate') }}</p>
                            @endif
                        </div>
                    </div>

                    <button type="submit" class="rd-btn rd-btn--primary rd-calc__submit">Рассчитать</button>
                    <p class="rd-calc__disclaimer">
                        Расчёт носит справочный характер и не является офертой: итоговую сумму таможня определяет
                        по документам на автомобиль и курсу валют на дату подачи декларации.
                    </p>
                </form>
            </div>

            @if ($result)
                @php
                    $money = fn (int $value): string => number_format($value, 0, ',', ' ') . ' ₽';
                    $util = $result->utilization;
                @endphp

                <section class="rd-static-page__card rd-calc-result" aria-labelledby="calc-result-title">
                    <h2 class="rd-calc-result__title" id="calc-result-title">Результат расчёта</h2>

                    <dl class="rd-calc-result__rows">
                        <div class="rd-calc-result__row">
                            <dt>Стоимость автомобиля</dt>
                            <dd>{{ $money($result->priceRub) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                Таможенная пошлина
                                <span class="rd-calc-result__note">{{ $result->dutyNote }}</span>
                            </dt>
                            <dd>{{ $money($result->dutyRub) }}</dd>
                        </div>
                        @if ($result->exciseRub > 0)
                            <div class="rd-calc-result__row">
                                <dt>
                                    Акциз
                                    <span class="rd-calc-result__note">{{ number_format($result->exciseRate, 0, ',', ' ') }} ₽ за 1 л. с.</span>
                                </dt>
                                <dd>{{ $money($result->exciseRub) }}</dd>
                            </div>
                        @endif
                        @if ($result->vatRub > 0)
                            <div class="rd-calc-result__row">
                                <dt>
                                    НДС
                                    <span class="rd-calc-result__note">{{ $result->vatRate }}% от стоимости, пошлины и акциза</span>
                                </dt>
                                <dd>{{ $money($result->vatRub) }}</dd>
                            </div>
                        @endif
                        <div class="rd-calc-result__row">
                            <dt>
                                Сбор за таможенные операции
                                <span class="rd-calc-result__note">по таможенной стоимости</span>
                            </dt>
                            <dd>{{ $money($result->feeRub) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                Утилизационный сбор
                                <span class="rd-calc-result__note">
                                    @if ($util->preferential)
                                        льготный коэффициент {{ str_replace('.', ',', (string) $util->coefficient) }} × {{ $money($util->baseRate) }}
                                    @else
                                        коэффициент {{ str_replace('.', ',', (string) $util->coefficient) }} × {{ $money($util->baseRate) }}
                                    @endif
                                </span>
                            </dt>
                            <dd>{{ $money($util->amount) }}</dd>
                        </div>
                        <div class="rd-calc-result__row rd-calc-result__row--total">
                            <dt>Итого платежей</dt>
                            <dd>{{ $money($result->totalRub) }}</dd>
                        </div>
                        <div class="rd-calc-result__row rd-calc-result__row--grand">
                            <dt>Итого с учётом стоимости автомобиля</dt>
                            <dd>{{ $money($result->totalWithCarRub) }}</dd>
                        </div>
                    </dl>
                </section>
            @endif

            <div class="rd-static-page__card">
                <div class="rd-static-page__prose">
                    <h2>Что входит в расчёт</h2>
                    <p><strong>Для личного пользования</strong> (физлицо, без перепродажи) автомобиль с ДВС облагается
                        единой ставкой пошлины (Решение Совета ЕЭК № 107): для машин до 3 лет — процент от стоимости,
                        но не менее суммы за см³ (от 2,5 до 20 € в зависимости от стоимости), для машин 3–5 лет
                        и старше 5 лет — евро за см³. Акциз и НДС при этом
                        не платятся, сверх пошлины начисляются сбор за таможенные операции и утилизационный сбор.</p>
                    <p><strong>Коммерческий ввоз</strong> (юрлицо, ИП, физлицо на перепродажу) — пошлина по ЕТТ ЕАЭС,
                        акциз по мощности (ст. 193 НК РФ), НДС 22% от стоимости, пошлины и акциза, сбор за таможенные
                        операции и утильсбор по коммерческим коэффициентам.</p>
                    <p><strong>Электромобили и последовательные гибриды</strong> — пошлина 15% таможенной стоимости,
                        акциз по 30-минутной мощности и НДС 22% платят и физлица; утильсбор считается по мощности
                        электромотора (льготный тариф — до 80 л. с.).</p>
                </div>
            </div>

            <div class="rd-static-page__card">
                <div class="rd-static-page__prose">
                    <h2>Частые вопросы</h2>
                    <details class="rd-calc-faq">
                        <summary>Почему утильсбор резко растёт при мощности выше 160 л. с.?</summary>
                        <p>С 1 декабря 2025 года льготные коэффициенты 0,17 и 0,26 (3 400 и 5 200 ₽) для личного
                            пользования действуют только при мощности до 160 л. с. и объёме до 3 л (для электромобилей —
                            до 80 л. с.). Выше этих порогов утильсбор считается по коэффициентам, привязанным к мощности,
                            и составляет сотни тысяч и миллионы рублей.</p>
                    </details>
                    <details class="rd-calc-faq">
                        <summary>Насколько точен расчёт?</summary>
                        <p>Калькулятор использует ставки 2026 года: пошлину по Решению Совета ЕЭК № 107 и ЕТТ ЕАЭС,
                            акциз по ст. 193 НК РФ, сбор за таможенные операции по ПП РФ № 1637 и утильсбор по ПП РФ
                            № 1291 в редакции ПП РФ № 1713. Таможня считает платежи по документам на конкретный
                            автомобиль и курсу валют на дату подачи декларации, поэтому результат справочный.</p>
                    </details>
                    <details class="rd-calc-faq">
                        <summary>Что проверить перед ввозом мощного автомобиля?</summary>
                        <p>Мощность в ПТС или СБКТС: одна и та же модель бывает в разных форсировках, а от одной
                            лошадиной силы зависит льготный утильсбор. Если в документах указаны кВт, переведите их
                            в лошадиные силы (1 кВт = 1,35962 л. с.) и не округляйте до пересчёта.</p>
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
                'name' => 'Калькулятор растаможки авто',
                'url' => route('calculators.customs'),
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
                        'name' => 'Почему утильсбор резко растёт при мощности выше 160 л. с.?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'С 1 декабря 2025 года льготные коэффициенты 0,17 и 0,26 (3 400 и 5 200 ₽) для личного пользования действуют только при мощности до 160 л. с. и объёме до 3 л (для электромобилей — до 80 л. с.). Выше этих порогов утильсбор считается по коэффициентам, привязанным к мощности.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Насколько точен расчёт?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Калькулятор использует ставки 2026 года. Таможня считает платежи по документам на конкретный автомобиль и курсу валют на дату подачи декларации, поэтому результат справочный.',
                        ],
                    ],
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
        </script>
    @endpush
@endsection
