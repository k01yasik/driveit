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
                <span aria-current="page">Диски</span>
            </nav>

            <header class="rd-static-page__head">
                <h1>Калькулятор дисков</h1>
                <p class="rd-static-page__lead">
                    Сравнение штатного и нового диска: на сколько колесо сместится наружу или внутрь,
                    как изменится колея, совпадут ли разболтовка (PCD) и центральное отверстие (DIA)
                    и какие шины подойдут к новому диску.
                </p>
            </header>

            <div class="rd-static-page__card">
                <form class="rd-calc" method="POST" action="{{ route('calculators.disks') }}" aria-label="Калькулятор дисков">
                    @csrf

                    <div class="rd-calc__group">
                        <h2 class="rd-calc__group-title">Штатный диск (как на автомобиле сейчас)</h2>
                        <div class="rd-calc__grid rd-calc__grid--3">
                            <div class="rd-field">
                                <label for="stock_j">Ширина обода J, дюймы</label>
                                <input id="stock_j" type="number" name="stock_j" value="{{ $val('stock_j', '6.5') }}"
                                       min="3.5" max="14" step="0.5" inputmode="decimal" placeholder="6.5"
                                       @if ($errors->has('stock_j')) aria-invalid="true" aria-describedby="stock_j-error" @endif>
                                @if ($errors->has('stock_j'))
                                    <p class="rd-field__error" id="stock_j-error" role="alert">{{ $errors->first('stock_j') }}</p>
                                @endif
                            </div>

                            <div class="rd-field">
                                <label for="stock_et">Вылет ET, мм</label>
                                <input id="stock_et" type="number" name="stock_et" value="{{ $val('stock_et', '45') }}"
                                       min="-80" max="120" step="1" inputmode="numeric" placeholder="45"
                                       @if ($errors->has('stock_et')) aria-invalid="true" aria-describedby="stock_et-error" @endif>
                                @if ($errors->has('stock_et'))
                                    <p class="rd-field__error" id="stock_et-error" role="alert">{{ $errors->first('stock_et') }}</p>
                                @endif
                            </div>

                            <div class="rd-field">
                                <label for="stock_d">Диаметр, дюймы</label>
                                <input id="stock_d" type="number" name="stock_d" value="{{ $val('stock_d', '16') }}"
                                       min="12" max="24" step="0.5" inputmode="decimal" placeholder="16"
                                       @if ($errors->has('stock_d')) aria-invalid="true" aria-describedby="stock_d-error" @endif>
                                @if ($errors->has('stock_d'))
                                    <p class="rd-field__error" id="stock_d-error" role="alert">{{ $errors->first('stock_d') }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="rd-calc__grid">
                            <div class="rd-field">
                                <label for="stock_pcd">Разболтовка (PCD)</label>
                                <input id="stock_pcd" type="text" name="stock_pcd" value="{{ $val('stock_pcd', '5x114.3') }}"
                                       inputmode="text" placeholder="5x114.3" autocomplete="off"
                                       @if ($errors->has('stock_pcd')) aria-invalid="true" aria-describedby="stock_pcd-error" @endif>
                                <p class="rd-field__hint">Число отверстий и диаметр их окружности, например 5x114.3.</p>
                                @if ($errors->has('stock_pcd'))
                                    <p class="rd-field__error" id="stock_pcd-error" role="alert">{{ $errors->first('stock_pcd') }}</p>
                                @endif
                            </div>

                            <div class="rd-field">
                                <label for="stock_dia">Центральное отверстие (DIA), мм</label>
                                <input id="stock_dia" type="number" name="stock_dia" value="{{ $val('stock_dia', '60.1') }}"
                                       min="40" max="130" step="0.1" inputmode="decimal" placeholder="60.1"
                                       @if ($errors->has('stock_dia')) aria-invalid="true" aria-describedby="stock_dia-error" @endif>
                                @if ($errors->has('stock_dia'))
                                    <p class="rd-field__error" id="stock_dia-error" role="alert">{{ $errors->first('stock_dia') }}</p>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="rd-calc__group">
                        <h2 class="rd-calc__group-title">Новый диск (который хотите поставить)</h2>
                        <div class="rd-calc__grid rd-calc__grid--3">
                            <div class="rd-field">
                                <label for="new_j">Ширина обода J, дюймы</label>
                                <input id="new_j" type="number" name="new_j" value="{{ $val('new_j', '7') }}"
                                       min="3.5" max="14" step="0.5" inputmode="decimal" placeholder="7"
                                       @if ($errors->has('new_j')) aria-invalid="true" aria-describedby="new_j-error" @endif>
                                @if ($errors->has('new_j'))
                                    <p class="rd-field__error" id="new_j-error" role="alert">{{ $errors->first('new_j') }}</p>
                                @endif
                            </div>

                            <div class="rd-field">
                                <label for="new_et">Вылет ET, мм</label>
                                <input id="new_et" type="number" name="new_et" value="{{ $val('new_et', '45') }}"
                                       min="-80" max="120" step="1" inputmode="numeric" placeholder="45"
                                       @if ($errors->has('new_et')) aria-invalid="true" aria-describedby="new_et-error" @endif>
                                @if ($errors->has('new_et'))
                                    <p class="rd-field__error" id="new_et-error" role="alert">{{ $errors->first('new_et') }}</p>
                                @endif
                            </div>

                            <div class="rd-field">
                                <label for="new_d">Диаметр, дюймы</label>
                                <input id="new_d" type="number" name="new_d" value="{{ $val('new_d', '16') }}"
                                       min="12" max="24" step="0.5" inputmode="decimal" placeholder="16"
                                       @if ($errors->has('new_d')) aria-invalid="true" aria-describedby="new_d-error" @endif>
                                @if ($errors->has('new_d'))
                                    <p class="rd-field__error" id="new_d-error" role="alert">{{ $errors->first('new_d') }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="rd-calc__grid">
                            <div class="rd-field">
                                <label for="new_pcd">Разболтовка (PCD)</label>
                                <input id="new_pcd" type="text" name="new_pcd" value="{{ $val('new_pcd', '5x114.3') }}"
                                       inputmode="text" placeholder="5x114.3" autocomplete="off"
                                       @if ($errors->has('new_pcd')) aria-invalid="true" aria-describedby="new_pcd-error" @endif>
                                <p class="rd-field__hint">Должна совпадать со штатной: 5x114.3, 5x120, 4x100 и т. п.</p>
                                @if ($errors->has('new_pcd'))
                                    <p class="rd-field__error" id="new_pcd-error" role="alert">{{ $errors->first('new_pcd') }}</p>
                                @endif
                            </div>

                            <div class="rd-field">
                                <label for="new_dia">Центральное отверстие (DIA), мм</label>
                                <input id="new_dia" type="number" name="new_dia" value="{{ $val('new_dia', '60.1') }}"
                                       min="40" max="130" step="0.1" inputmode="decimal" placeholder="60.1"
                                       @if ($errors->has('new_dia')) aria-invalid="true" aria-describedby="new_dia-error" @endif>
                                @if ($errors->has('new_dia'))
                                    <p class="rd-field__error" id="new_dia-error" role="alert">{{ $errors->first('new_dia') }}</p>
                                @endif
                            </div>
                        </div>
                    </div>

                    <p class="rd-field__hint">
                        Параметры выбиты на внутренней стороне диска: 6,5J × 16 ET45, разболтовка 5×114,3,
                        DIA 60,1. DIA штатного диска равна диаметру ступицы.
                    </p>

                    <button type="submit" class="rd-btn rd-btn--primary rd-calc__submit">Рассчитать</button>
                    <p class="rd-calc__disclaimer">
                        Расчёт носит справочный характер и не является офертой: допустимость диска зависит
                        от конкретной модели автомобиля — зазоров в арках, суппортов, подвески и требований
                        производителя.
                    </p>
                </form>
            </div>

            @if ($result)
                @php
                    $num = fn (float $v): string => rtrim(rtrim(number_format($v, 2, ',', ''), '0'), ',');
                    $mm1 = fn (float $v): string => number_format($v, 1, ',', ' ') . ' мм';
                    $mm2 = fn (float $v): string => number_format($v, 2, ',', ' ');
                    $signed = fn (float $v, int $decimals = 2): string => ($v > 0 ? '+' : ($v < 0 ? '−' : '')) . number_format(abs($v), $decimals, ',', ' ');
                    $et = fn (float $v): string => ($v < 0 ? '−' : '') . $num(abs($v));
                    $diskLabel = fn ($d): string => $num($d->widthJ) . 'J × ' . $num($d->diameter) . '″, ET ' . $et($d->et) . ', ' . $d->pcdLabel() . ', DIA ' . $num($d->centerBore);
                    $maxShift = $num($maxOuterShift);
                @endphp

                <section class="rd-static-page__card rd-calc-result" aria-labelledby="calc-result-title">
                    <h2 class="rd-calc-result__title" id="calc-result-title">Результат расчёта</h2>

                    <p class="rd-calc-result__range">
                        Наружная кромка: <strong><span class="rd-calc-result__sum">{{ $signed($result->outerShiftMm) }} мм</span></strong>
                        <span class="rd-calc-result__note">{{ $result->outerShiftMm > 0 ? 'колесо выступает наружу' : ($result->outerShiftMm < 0 ? 'колесо уходит внутрь' : 'положение не меняется') }}</span>
                    </p>

                    @if ($result->verdict === 'fail')
                        <div class="rd-calc-result__verdict rd-calc-result__verdict--fail">
                            <p>Диск не подойдёт:</p>
                            <ul>
                                @if (! $result->pcdMatches)
                                    <li>разболтовка не совпадает: {{ $result->new->pcdLabel() }} вместо {{ $result->stock->pcdLabel() }}.</li>
                                @endif
                                @if (! $result->diaFits)
                                    <li>центральное отверстие меньше ступицы: {{ $num($result->new->centerBore) }} мм против {{ $num($result->stock->centerBore) }} мм — диск не наденется.</li>
                                @endif
                            </ul>
                        </div>
                    @elseif ($result->verdict === 'warn')
                        <p class="rd-calc-result__verdict rd-calc-result__verdict--warn">
                            Смещение превышает допустимые ±{{ $maxShift }} мм: колесо может задевать за арку,
                            а изменённый вылет увеличивает нагрузку на подшипники и меняет поведение машины
                            в поворотах.
                        </p>
                    @else
                        <p class="rd-calc-result__verdict rd-calc-result__verdict--ok">
                            Диск подходит: разболтовка совпадает, смещения в пределах ±{{ $maxShift }} мм.
                        </p>
                    @endif

                    <dl class="rd-calc-result__rows">
                        <div class="rd-calc-result__row">
                            <dt>Штатный диск</dt>
                            <dd>{{ $diskLabel($result->stock) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Новый диск</dt>
                            <dd>{{ $diskLabel($result->new) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                Ширина обода
                                <span class="rd-calc-result__note">{{ $mm1($result->stockWidthMm) }} → {{ $mm1($result->newWidthMm) }}</span>
                            </dt>
                            <dd>{{ $signed($result->widthDiffMm, 1) }} мм</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                Вылет ET
                                <span class="rd-calc-result__note">чем меньше ET, тем сильнее диск выступает наружу</span>
                            </dt>
                            <dd>ET {{ $et($result->stock->et) }} → ET {{ $et($result->new->et) }}@if ($result->new->et != $result->stock->et) ({{ $signed($result->new->et - $result->stock->et, 0) }} мм)@endif</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                Наружная кромка
                                <span class="rd-calc-result__note">«+» — наружу, «−» — внутрь</span>
                            </dt>
                            <dd>{{ $signed($result->outerShiftMm) }} мм</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                Внутренняя кромка
                                <span class="rd-calc-result__note">«+» — внутрь, к подвеске</span>
                            </dt>
                            <dd>{{ $signed($result->innerShiftMm) }} мм</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                Колея
                                <span class="rd-calc-result__note">два колеса, если диски одинаковые</span>
                            </dt>
                            <dd>{{ $signed($result->trackChangeMm, 1) }} мм</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Разболтовка (PCD)</dt>
                            <dd>{{ $result->pcdMatches ? 'совпадает (' . $result->new->pcdLabel() . ')' : 'не совпадает (' . $result->new->pcdLabel() . ' ≠ ' . $result->stock->pcdLabel() . ')' }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Центральное отверстие (DIA)</dt>
                            <dd>
                                @if ($result->diaGapMm < 0)
                                    меньше ступицы на {{ $mm1(abs($result->diaGapMm)) }} ({{ $num($result->new->centerBore) }} → {{ $num($result->stock->centerBore) }})
                                @elseif ($result->diaGapMm > 0)
                                    больше на {{ $mm1($result->diaGapMm) }} — нужны кольца {{ $num($result->new->centerBore) }} → {{ $num($result->stock->centerBore) }}
                                @else
                                    совпадает ({{ $num($result->new->centerBore) }} мм)
                                @endif
                            </dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Диаметр диска</dt>
                            <dd>{{ $num($result->stock->diameter) }}″ → {{ $num($result->new->diameter) }}″</dd>
                        </div>
                        <div class="rd-calc-result__row rd-calc-result__row--total">
                            <dt>
                                Рекомендуемая ширина шин
                                <span class="rd-calc-result__note">для диска {{ $num($result->new->widthJ) }}J</span>
                            </dt>
                            <dd>{{ $result->tireWidthMin }}–{{ $result->tireWidthMax }} мм</dd>
                        </div>
                    </dl>
                </section>
            @endif

            <div class="rd-static-page__card">
                <div class="rd-static-page__prose">
                    <h2>Как читать параметры диска и что считает калькулятор</h2>
                    <p><strong>6,5J × 16 ET45</strong>: 6,5 — ширина обода в дюймах (165,1 мм), J — профиль
                        посадочной полки, 16 — диаметр в дюймах, ET45 — вылет: расстояние от привалочной
                        плоскости до середины обода. Чем меньше ET, тем сильнее диск выступает наружу;
                        отрицательный ET встречается на «глубоких» дисках.</p>
                    <p>При смене диска кромки обода смещаются так:
                        <strong>наружная = (Wнов − Wштат) / 2 − (ETнов − ETштат)</strong>,
                        <strong>внутренняя = (Wнов − Wштат) / 2 + (ETнов − ETштат)</strong>,
                        где W — ширина обода в мм. «+» у наружной кромки означает наружу, у внутренней —
                        внутрь, к подвеске. Колея при одинаковых дисках слева и справа меняется на удвоенное
                        смещение наружной кромки.</p>
                    <p><strong>Разболтовка (PCD)</strong> должна совпадать точно: 5×114,3 и 5×120 — разные
                        диски, переходные адаптеры меняют вылет и не всегда допустимы. <strong>DIA</strong>
                        нового диска не может быть меньше ступицы; если больше — ставятся центровочные кольца,
                        чтобы колесо не «било» на скорости.</p>
                    <p>Смещения до ±10 мм считаются допустимыми, но точные пределы зависят от автомобиля:
                        широкие диски с маленьким вылетом цепляют за арки и суппорты, а большой вылет
                        нагружает подшипники. Диаметр диска на вылет не влияет — при его смене подбирайте
                        шину по <a href="{{ route('calculators.tires') }}">шинному калькулятору</a>.</p>
                </div>
            </div>

            <div class="rd-static-page__card">
                <div class="rd-static-page__prose">
                    <h2>Частые вопросы</h2>
                    <details class="rd-calc-faq">
                        <summary>Что означают параметры 6,5J × 16 ET45 5×114,3 DIA 60,1?</summary>
                        <p>6,5J — ширина обода 6,5 дюйма, 16 — диаметр 16 дюймов, ET45 — вылет 45 мм,
                            5×114,3 — пять отверстий на окружности диаметром 114,3 мм, DIA 60,1 — диаметр
                            центрального отверстия 60,1 мм. Все параметры выбиты на внутренней стороне диска.</p>
                    </details>
                    <details class="rd-calc-faq">
                        <summary>Можно ли поставить диск с другим вылетом ET?</summary>
                        <p>Небольшое отклонение (до ±10 мм) обычно допустимо, но всё зависит от модели:
                            уменьшение ET выдвигает колесо наружу и может привести к задеванию за арку,
                            увеличение — приближает к суппорту и подвеске. Большое отклонение меняет нагрузку
                            на подшипники и поведение машины.</p>
                    </details>
                    <details class="rd-calc-faq">
                        <summary>Что делать, если DIA нового диска больше ступицы?</summary>
                        <p>Поставить центровочные (переходные) кольца под диаметр ступицы — они устраняют люфт
                            и вибрацию. Если DIA меньше ступицы, диск не наденется: расточка диска не
                            рекомендуется производителями.</p>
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
                'name' => 'Калькулятор дисков',
                'url' => route('calculators.disks'),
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
                        'name' => 'Что означают параметры 6,5J × 16 ET45 5×114,3 DIA 60,1?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => '6,5J — ширина обода 6,5 дюйма, 16 — диаметр 16 дюймов, ET45 — вылет 45 мм, 5×114,3 — пять отверстий на окружности диаметром 114,3 мм, DIA 60,1 — диаметр центрального отверстия 60,1 мм.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Можно ли поставить диск с другим вылетом ET?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Небольшое отклонение (до ±10 мм) обычно допустимо, но зависит от модели: уменьшение ET выдвигает колесо наружу, увеличение — приближает к суппорту и подвеске.',
                        ],
                    ],
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
        </script>
    @endpush
@endsection
