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
                <span aria-current="page">Утильсбор</span>
            </nav>

            <header class="rd-static-page__head">
                <h1>Калькулятор утильсбора</h1>
                <p class="rd-static-page__lead">
                    Утилизационный сбор на легковой автомобиль категории M1 по коэффициентам 2026 года:
                    ДВС, параллельные гибриды, электромобили и последовательные гибриды.
                </p>
            </header>

            <div class="rd-static-page__card">
                <form class="rd-calc" method="POST" action="{{ route('calculators.utilization') }}" aria-label="Калькулятор утильсбора">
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
                                <option value="ice" @selected($val('engine', 'ice') === 'ice')>ДВС / параллельный гибрид</option>
                                <option value="ev" @selected($val('engine') === 'ev')>Электро / послед. гибрид</option>
                            </select>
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
                                       step="any" inputmode="decimal" placeholder="253"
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
                    </div>

                    <button type="submit" class="rd-btn rd-btn--primary rd-calc__submit">Рассчитать</button>
                    <p class="rd-calc__disclaimer">
                        Расчёт носит справочный характер и не является офертой: итоговую сумму таможня определяет
                        по документам на автомобиль (мощность и объём двигателя).
                    </p>
                </form>
            </div>

            @if ($result)
                @php
                    $money = fn (int $value): string => number_format($value, 0, ',', ' ') . ' ₽';
                    $coefficient = str_replace('.', ',', (string) $result->coefficient);
                    $num = fn (?float $value): string => $value === null ? '' : str_replace('.', ',', rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.'));
                    if ($result->powerMaxKw === null) {
                        $kwRange = 'свыше ' . $num($result->powerMinKw) . ' кВт';
                    } elseif ((float) $result->powerMinKw <= 0.0) {
                        $kwRange = 'до ' . $num($result->powerMaxKw) . ' кВт';
                    } else {
                        $kwRange = $num($result->powerMinKw) . '–' . $num($result->powerMaxKw) . ' кВт';
                    }
                    $hpMin = (int) round((float) $result->powerMinKw * 1.35962);
                    $hpMax = $result->powerMaxKw === null ? null : (int) round($result->powerMaxKw * 1.35962);
                    $hpRange = $hpMax === null
                        ? 'свыше ' . $hpMin . ' л. с.'
                        : ($hpMin > 0 ? $hpMin . '–' . $hpMax . ' л. с.' : 'до ' . $hpMax . ' л. с.');
                @endphp

                <section class="rd-static-page__card rd-calc-result" aria-labelledby="calc-result-title">
                    <h2 class="rd-calc-result__title" id="calc-result-title">Результат расчёта</h2>

                    <dl class="rd-calc-result__rows">
                        <div class="rd-calc-result__row">
                            <dt>
                                Коэффициент
                                <span class="rd-calc-result__note">
                                    @if ($result->preferential)
                                        льготный коэффициент для личного пользования
                                    @else
                                        диапазон мощности: {{ $kwRange }} ({{ $hpRange }})
                                    @endif
                                </span>
                            </dt>
                            <dd>{{ $coefficient }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Базовая ставка</dt>
                            <dd>{{ $money($result->baseRate) }}</dd>
                        </div>
                        <div class="rd-calc-result__row rd-calc-result__row--total">
                            <dt>Утилизационный сбор</dt>
                            <dd>{{ $money($result->amount) }}</dd>
                        </div>
                    </dl>
                </section>
            @endif

            <div class="rd-static-page__card">
                <div class="rd-static-page__prose">
                    <h2>Как считается утильсбор</h2>
                    <p>Сбор равен базовой ставке 20 000 ₽, умноженной на коэффициент из перечня к постановлению
                        Правительства РФ № 1291 (в редакции постановления № 1713, действует с 1 декабря 2025 года).
                        Коэффициент зависит от типа двигателя, объёма, мощности, возраста автомобиля и от того,
                        ввозится ли машина для личного пользования.</p>
                    <p><strong>Льготные коэффициенты 0,17 и 0,26</strong> (3 400 и 5 200 ₽) для личного пользования
                        действуют, если одновременно выполнены условия: мощность ДВС не выше 160 л. с. и объём не более
                        3 л (для электромобилей и последовательных гибридов — 30-минутная мощность не выше 80 л. с.),
                        автомобиль регистрируют на плательщика и не продают в течение 12 месяцев с даты оформления
                        таможенного приходного ордера.</p>
                    <p><strong>Коммерческий ввоз</strong> (юрлицо, ИП, физлицо на перепродажу) — сбор по коммерческим
                        коэффициентам: даже для машин до 160 л. с. он заметно выше льготного, а свыше 160 л. с.
                        считается по мощности.</p>
                </div>
            </div>

            <div class="rd-static-page__card">
                <div class="rd-static-page__prose">
                    <h2>Частые вопросы</h2>
                    <details class="rd-calc-faq">
                        <summary>Кто платит утильсбор?</summary>
                        <p>При ввозе легкового автомобиля для личного пользования — физлицо, которое его ввозит.
                            При коммерческом ввозе — юрлицо, ИП или физлицо, если машина ввозится на перепродажу
                            либо условия личного пользования не выполнены.</p>
                    </details>
                    <details class="rd-calc-faq">
                        <summary>Почему при мощности 161 л. с. сбор вырастает в разы?</summary>
                        <p>Льготные 0,17 и 0,26 применяются только до 160 л. с. включительно. Начиная с 161 л. с.
                            действует коэффициент, привязанный к диапазону мощности, — например, для 2-литрового
                            двигателя мощностью 250–280 л. с. он равен 57,12, то есть 1 142 400 ₽ за новый автомобиль.</p>
                    </details>
                    <details class="rd-calc-faq">
                        <summary>Насколько точен расчёт?</summary>
                        <p>Калькулятор использует коэффициенты 2026 года из перечня к ПП РФ № 1291 в редакции
                            ПП РФ № 1713. Таможня считает сбор по документам на конкретный автомобиль, поэтому
                            результат справочный: перед сделкой сверьте мощность и объём двигателя в ПТС или СБКТС.</p>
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
                'name' => 'Калькулятор утильсбора',
                'url' => route('calculators.utilization'),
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
                        'name' => 'Кто платит утильсбор?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'При ввозе легкового автомобиля для личного пользования — физлицо, которое его ввозит. При коммерческом ввозе — юрлицо, ИП или физлицо, если машина ввозится на перепродажу либо условия личного пользования не выполнены.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Почему при мощности 161 л. с. сбор вырастает в разы?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Льготные коэффициенты 0,17 и 0,26 применяются только до 160 л. с. включительно. Начиная с 161 л. с. действует коэффициент, привязанный к диапазону мощности.',
                        ],
                    ],
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
        </script>
    @endpush
@endsection
