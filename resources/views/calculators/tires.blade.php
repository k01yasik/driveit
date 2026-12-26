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
                <span aria-current="page">Шины</span>
            </nav>

            <header class="rd-static-page__head">
                <h1>Калькулятор шин</h1>
                <p class="rd-static-page__lead">
                    Сравнение двух размеров шин: внешний диаметр, клиренс, показания спидометра,
                    ширина колеса и рекомендуемая ширина диска. Пример маркировки — 205/55 R16.
                </p>
            </header>

            <div class="rd-static-page__card">
                <form class="rd-calc" method="POST" action="{{ route('calculators.tires') }}" aria-label="Калькулятор шин">
                    @csrf

                    <div class="rd-calc__group">
                        <h2 class="rd-calc__group-title">Штатный размер (как на автомобиле сейчас)</h2>
                        <div class="rd-calc__grid rd-calc__grid--3">
                            <div class="rd-field">
                                <label for="stock_width">Ширина, мм</label>
                                <input id="stock_width" type="number" name="stock_width" value="{{ $val('stock_width', '205') }}"
                                       min="100" max="400" step="1" inputmode="numeric" placeholder="205"
                                       @if ($errors->has('stock_width')) aria-invalid="true" aria-describedby="stock_width-error" @endif>
                                @if ($errors->has('stock_width'))
                                    <p class="rd-field__error" id="stock_width-error" role="alert">{{ $errors->first('stock_width') }}</p>
                                @endif
                            </div>

                            <div class="rd-field">
                                <label for="stock_aspect">Профиль (высота), %</label>
                                <input id="stock_aspect" type="number" name="stock_aspect" value="{{ $val('stock_aspect', '55') }}"
                                       min="20" max="100" step="any" inputmode="decimal" placeholder="55"
                                       @if ($errors->has('stock_aspect')) aria-invalid="true" aria-describedby="stock_aspect-error" @endif>
                                @if ($errors->has('stock_aspect'))
                                    <p class="rd-field__error" id="stock_aspect-error" role="alert">{{ $errors->first('stock_aspect') }}</p>
                                @endif
                            </div>

                            <div class="rd-field">
                                <label for="stock_diameter">Диаметр диска, дюймы</label>
                                <input id="stock_diameter" type="number" name="stock_diameter" value="{{ $val('stock_diameter', '16') }}"
                                       min="12" max="24" step="0.5" inputmode="decimal" placeholder="16"
                                       @if ($errors->has('stock_diameter')) aria-invalid="true" aria-describedby="stock_diameter-error" @endif>
                                @if ($errors->has('stock_diameter'))
                                    <p class="rd-field__error" id="stock_diameter-error" role="alert">{{ $errors->first('stock_diameter') }}</p>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="rd-calc__group">
                        <h2 class="rd-calc__group-title">Новый размер (который хотите поставить)</h2>
                        <div class="rd-calc__grid rd-calc__grid--3">
                            <div class="rd-field">
                                <label for="new_width">Ширина, мм</label>
                                <input id="new_width" type="number" name="new_width" value="{{ $val('new_width', '215') }}"
                                       min="100" max="400" step="1" inputmode="numeric" placeholder="215"
                                       @if ($errors->has('new_width')) aria-invalid="true" aria-describedby="new_width-error" @endif>
                                @if ($errors->has('new_width'))
                                    <p class="rd-field__error" id="new_width-error" role="alert">{{ $errors->first('new_width') }}</p>
                                @endif
                            </div>

                            <div class="rd-field">
                                <label for="new_aspect">Профиль (высота), %</label>
                                <input id="new_aspect" type="number" name="new_aspect" value="{{ $val('new_aspect', '55') }}"
                                       min="20" max="100" step="any" inputmode="decimal" placeholder="55"
                                       @if ($errors->has('new_aspect')) aria-invalid="true" aria-describedby="new_aspect-error" @endif>
                                @if ($errors->has('new_aspect'))
                                    <p class="rd-field__error" id="new_aspect-error" role="alert">{{ $errors->first('new_aspect') }}</p>
                                @endif
                            </div>

                            <div class="rd-field">
                                <label for="new_diameter">Диаметр диска, дюймы</label>
                                <input id="new_diameter" type="number" name="new_diameter" value="{{ $val('new_diameter', '16') }}"
                                       min="12" max="24" step="0.5" inputmode="decimal" placeholder="16"
                                       @if ($errors->has('new_diameter')) aria-invalid="true" aria-describedby="new_diameter-error" @endif>
                                @if ($errors->has('new_diameter'))
                                    <p class="rd-field__error" id="new_diameter-error" role="alert">{{ $errors->first('new_diameter') }}</p>
                                @endif
                            </div>
                        </div>
                    </div>

                    <p class="rd-field__hint">
                        Размер указан на боковине шины: 205 — ширина в мм, 55 — высота профиля в процентах
                        от ширины, R16 — посадочный диаметр диска в дюймах.
                    </p>

                    <button type="submit" class="rd-btn rd-btn--primary rd-calc__submit">Рассчитать</button>
                    <p class="rd-calc__disclaimer">
                        Расчёт носит справочный характер и не является офертой: допустимость размера зависит
                        от рекомендаций производителя автомобиля, вылета диска и зазоров в колёсных арках.
                    </p>
                </form>
            </div>

            @if ($result)
                @php
                    $mm1 = fn (float $v): string => number_format($v, 1, ',', ' ') . ' мм';
                    $mm0 = fn (float $v): string => number_format((float) round($v), 0, ',', ' ') . ' мм';
                    $signed = fn (float $v): string => ($v > 0 ? '+' : ($v < 0 ? '−' : '')) . number_format(abs($v), 1, ',', ' ');
                    $signedPercent = fn (float $v): string => ($v > 0 ? '+' : ($v < 0 ? '−' : '')) . number_format(abs($v), 2, ',', ' ') . ' %';
                    $percent = fn (float $v): string => number_format($v, 2, ',', ' ') . ' %';
                    $inches = fn (float $v): string => rtrim(rtrim(number_format($v, 2, ',', ''), '0'), ',');
                    $sizeLabel = fn ($s): string => $inches($s->width) . '/' . $inches($s->aspect) . ' R' . $inches($s->diameter);
                    $inch1 = fn (float $v): string => number_format($v, 1, ',', '');
                @endphp

                <section class="rd-static-page__card rd-calc-result" aria-labelledby="calc-result-title">
                    <h2 class="rd-calc-result__title" id="calc-result-title">Результат расчёта</h2>

                    <p class="rd-calc-result__range">
                        Внешний диаметр: <strong><span class="rd-calc-result__sum">{{ $mm1($result->new->outerDiameter) }}</span></strong>
                        <span class="rd-calc-result__note">вместо {{ $mm1($result->stock->outerDiameter) }} ({{ $signed($result->diameterDiff) }} мм, {{ $signedPercent($result->diameterDiffPercent) }})</span>
                    </p>

                    <p class="rd-calc-result__verdict {{ $result->acceptable ? 'rd-calc-result__verdict--ok' : 'rd-calc-result__verdict--warn' }}">
                        @if ($result->acceptable)
                            В пределах допустимого: отклонение диаметра {{ $percent(abs($result->diameterDiffPercent)) }},
                            норма — до ±{{ $inches($maxDeviation) }} %.
                        @else
                            Отклонение диаметра {{ $percent(abs($result->diameterDiffPercent)) }} превышает допустимые
                            ±{{ $inches($maxDeviation) }} %: спидометр будет ошибаться, возможны задевания за арки
                            и некорректная работа ABS.
                        @endif
                    </p>

                    <dl class="rd-calc-result__rows">
                        <div class="rd-calc-result__row">
                            <dt>Штатный размер</dt>
                            <dd>{{ $sizeLabel($result->stock) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Новый размер</dt>
                            <dd>{{ $sizeLabel($result->new) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                Внешний диаметр
                                <span class="rd-calc-result__note">{{ $mm1($result->stock->outerDiameter) }} → {{ $mm1($result->new->outerDiameter) }}</span>
                            </dt>
                            <dd>{{ $signed($result->diameterDiff) }} мм ({{ $signedPercent($result->diameterDiffPercent) }})</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                Клиренс
                                <span class="rd-calc-result__note">половина разницы диаметров</span>
                            </dt>
                            <dd>{{ $signed($result->clearanceDiff) }} мм</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                Спидометр при 100 км/ч
                                <span class="rd-calc-result__note">реальная скорость</span>
                            </dt>
                            <dd>{{ number_format($result->realSpeedAt100, 2, ',', ' ') }} км/ч</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                Ширина колеса
                                <span class="rd-calc-result__note">{{ $mm1($result->stock->width) }} → {{ $mm1($result->new->width) }}</span>
                            </dt>
                            <dd>{{ $signed($result->widthDiff) }} мм</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                Высота профиля
                                <span class="rd-calc-result__note">{{ $mm1($result->stock->sidewall) }} → {{ $mm1($result->new->sidewall) }}</span>
                            </dt>
                            <dd>{{ $mm1($result->new->sidewall) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                Длина окружности
                                <span class="rd-calc-result__note">{{ $mm0($result->stock->circumference) }} → {{ $mm0($result->new->circumference) }}</span>
                            </dt>
                            <dd>{{ $mm0($result->new->circumference) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                Оборотов на км
                                <span class="rd-calc-result__note">{{ $result->stock->revsPerKm }} → {{ $result->new->revsPerKm }}</span>
                            </dt>
                            <dd>{{ $result->new->revsPerKm }}</dd>
                        </div>
                        <div class="rd-calc-result__row rd-calc-result__row--total">
                            <dt>
                                Рекомендуемая ширина диска
                                <span class="rd-calc-result__note">для шины {{ $mm1($result->new->width) }}</span>
                            </dt>
                            <dd>{{ $inch1($result->new->rimWidthMin) }}–{{ $inch1($result->new->rimWidthMax) }} дюйма</dd>
                        </div>
                    </dl>
                </section>
            @endif

            <div class="rd-static-page__card">
                <div class="rd-static-page__prose">
                    <h2>Как читать маркировку и что считает калькулятор</h2>
                    <p>В размере <strong>205/55 R16</strong>: 205 — ширина профиля в миллиметрах, 55 — высота
                        профиля в процентах от ширины (здесь 112,75 мм), 16 — посадочный диаметр диска в дюймах
                        (406,4 мм). Радиус «R» означает радиальную конструкцию шины, а не радиус в сантиметрах.</p>
                    <p><strong>Внешний диаметр</strong> = диаметр диска + 2 × высота профиля: для 205/55 R16 это
                        406,4 + 2 × 112,75 = 631,9 мм. <strong>Длина окружности</strong> = π × диаметр, а число
                        оборотов на километр — 1 000 000 / длина окружности.</p>
                    <p><strong>Допустимое отклонение</strong> внешнего диаметра от штатного — до ±3 %: при большем
                        отклонении спидометр начинает заметно врать, меняется клиренс, а автоматика (ABS, ESP,
                        коробка) может работать некорректно. Изменение диаметра на 1 мм меняет клиренс на 0,5 мм,
                        так как колесо опирается на землю нижней точкой.</p>
                    <p><strong>Ширина диска</strong> подбирается под ширину шины: для 215 мм подходят диски
                        5,5–7,5 дюйма (точные значения — в рекомендациях производителя шин). Широкие шины на узком
                        диске «домиком» изнашиваются неравномерно, а узкие на широком — растягиваются.</p>
                </div>
            </div>

            <div class="rd-static-page__card">
                <div class="rd-static-page__prose">
                    <h2>Частые вопросы</h2>
                    <details class="rd-calc-faq">
                        <summary>На сколько можно отклоняться от штатного размера шин?</summary>
                        <p>Общепринятое правило — не более ±3 % по внешнему диаметру. Например, для 205/55 R16
                            (631,9 мм) подходят размеры с диаметром от 613 до 651 мм: 215/55 R16 (642,9 мм),
                            195/60 R16 (640,4 мм), 205/60 R16 (652,4 мм — уже на границе). Перед покупкой
                            сверьтесь с рекомендациями производителя автомобиля.</p>
                    </details>
                    <details class="rd-calc-faq">
                        <summary>Что означают цифры в размере 205/55 R16?</summary>
                        <p>205 — ширина шины в миллиметрах, 55 — высота профиля в процентах от ширины (112,75 мм),
                            R — радиальная конструкция, 16 — диаметр диска в дюймах. Буква R не имеет отношения
                            к радиусу.</p>
                    </details>
                    <details class="rd-calc-faq">
                        <summary>Можно ли поставить шину шире на тот же диск?</summary>
                        <p>Да, если ширина шины попадает в допустимый диапазон для вашего диска. Для шины 215 мм
                            это диски 5,5–7,5 дюйма, для 225 мм — 6,0–8,0 дюйма. Также учитывайте вылет диска (ET):
                            при смене ширины диска колесо может начать задевать за арку или суппорт.</p>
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
                'name' => 'Калькулятор шин',
                'url' => route('calculators.tires'),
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
                        'name' => 'На сколько можно отклоняться от штатного размера шин?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Общепринятое правило — не более ±3 % по внешнему диаметру; перед покупкой сверьтесь с рекомендациями производителя автомобиля.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Что означают цифры в размере 205/55 R16?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => '205 — ширина шины в миллиметрах, 55 — высота профиля в процентах от ширины, R — радиальная конструкция, 16 — диаметр диска в дюймах.',
                        ],
                    ],
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
        </script>
    @endpush
@endsection
