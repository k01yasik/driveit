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
                <span aria-current="page">Лизинг</span>
            </nav>

            <header class="rd-static-page__head">
                <h1>Калькулятор лизинга автомобиля</h1>
                <p class="rd-static-page__lead">
                    Лизинговый платёж по ставке финансирования: стоимость автомобиля, аванс, срок договора
                    и выкупная стоимость — платёж, сумма выплат и удорожание за срок.
                </p>
            </header>

            <div class="rd-static-page__card">
                <form class="rd-calc" method="POST" action="{{ route('calculators.leasing') }}" aria-label="Калькулятор лизинга">
                    @csrf

                    <div class="rd-calc__grid">
                        <div class="rd-field">
                            <label for="price">Стоимость автомобиля, ₽</label>
                            <input id="price" type="number" name="price" value="{{ $val('price') }}" min="50000" max="100000000"
                                   step="1000" inputmode="numeric" placeholder="1500000"
                                   @if ($errors->has('price')) aria-invalid="true" aria-describedby="price-error" @endif>
                            <p class="rd-field__hint">Цена предмета лизинга по договору купли-продажи.</p>
                            @if ($errors->has('price'))
                                <p class="rd-field__error" id="price-error" role="alert">{{ $errors->first('price') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="advance">Аванс, %</label>
                            <input id="advance" type="number" name="advance" value="{{ $val('advance', '20') }}" min="0" max="90"
                                   step="any" inputmode="decimal" placeholder="20"
                                   @if ($errors->has('advance')) aria-invalid="true" aria-describedby="advance-error" @endif>
                            <p class="rd-field__hint">Обычно 10–49 % стоимости. Сумма в рублях — в результате расчёта.</p>
                            @if ($errors->has('advance'))
                                <p class="rd-field__error" id="advance-error" role="alert">{{ $errors->first('advance') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="term">Срок договора, месяцев</label>
                            <input id="term" type="number" name="term" value="{{ $val('term', '36') }}" min="6" max="120"
                                   step="1" inputmode="numeric" placeholder="36"
                                   @if ($errors->has('term')) aria-invalid="true" aria-describedby="term-error" @endif>
                            <p class="rd-field__hint">Для автомобилей обычно 12–60 месяцев.</p>
                            @if ($errors->has('term'))
                                <p class="rd-field__error" id="term-error" role="alert">{{ $errors->first('term') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="rate">Ставка финансирования, % годовых</label>
                            <input id="rate" type="number" name="rate" value="{{ $val('rate') }}" min="0" max="60"
                                   step="any" inputmode="decimal" placeholder="15"
                                   @if ($errors->has('rate')) aria-invalid="true" aria-describedby="rate-error" @endif>
                            <p class="rd-field__hint">Ставка, по которой лизинговая компания считает проценты; уточняйте в графике платежей.</p>
                            @if ($errors->has('rate'))
                                <p class="rd-field__error" id="rate-error" role="alert">{{ $errors->first('rate') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="buyout">Выкупная стоимость, %</label>
                            <input id="buyout" type="number" name="buyout" value="{{ $val('buyout', '10') }}" min="0" max="60"
                                   step="any" inputmode="decimal" placeholder="10"
                                   @if ($errors->has('buyout')) aria-invalid="true" aria-describedby="buyout-error" @endif>
                            <p class="rd-field__hint">Остаточная цена, которую вы платите в конце договора, чтобы забрать автомобиль. 0 % — выкуп в последнем платеже.</p>
                            @if ($errors->has('buyout'))
                                <p class="rd-field__error" id="buyout-error" role="alert">{{ $errors->first('buyout') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="compare_rate">Ставка автокредита для сравнения, % (необязательно)</label>
                            <input id="compare_rate" type="number" name="compare_rate" value="{{ $val('compare_rate') }}" min="0" max="60"
                                   step="any" inputmode="decimal" placeholder="20"
                                   @if ($errors->has('compare_rate')) aria-invalid="true" aria-describedby="compare_rate-error" @endif>
                            <p class="rd-field__hint">Укажите ставку автокредита — в результате появится таблица сравнения лизинга и кредита на тех же условиях.</p>
                            @if ($errors->has('compare_rate'))
                                <p class="rd-field__error" id="compare_rate-error" role="alert">{{ $errors->first('compare_rate') }}</p>
                            @endif
                        </div>
                    </div>

                    <button type="submit" class="rd-btn rd-btn--primary rd-calc__submit">Рассчитать</button>
                    <p class="rd-calc__disclaimer">
                        Расчёт носит справочный характер и не является офертой: лизинговая компания считает график
                        по своей методике, а лизинговые платежи облагаются НДС (22 % с 2026 года), который в
                        калькуляторе отдельно не выделяется.
                    </p>
                </form>
            </div>

            @if ($result)
                @php
                    $money = fn (float $value): string => number_format((float) round($value), 0, ',', ' ') . ' ₽';
                    $num = fn (float $value): string => rtrim(rtrim(number_format($value, 2, ',', ''), '0'), ',');
                    $percent = fn (float $value): string => number_format($value, 2, ',', ' ') . ' %';
                @endphp

                <section class="rd-static-page__card rd-calc-result" aria-labelledby="calc-result-title">
                    <h2 class="rd-calc-result__title" id="calc-result-title">Результат расчёта</h2>

                    <p class="rd-calc-result__range">
                        Платёж в месяц: <strong><span class="rd-calc-result__sum">{{ $money($result->payment) }}</span></strong>
                    </p>

                    <dl class="rd-calc-result__rows">
                        <div class="rd-calc-result__row">
                            <dt>Стоимость автомобиля</dt>
                            <dd>{{ $money($result->price) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Аванс</dt>
                            <dd>{{ $money($result->advanceAmount) }} ({{ $num((float) $val('advance')) }} %)</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Сумма финансирования</dt>
                            <dd>{{ $money($result->financed) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Ставка и срок</dt>
                            <dd>{{ $num($result->rate) }} % · {{ $result->termMonths }} мес.</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Выкупная стоимость</dt>
                            <dd>{{ $money($result->buyoutAmount) }} ({{ $num((float) $val('buyout')) }} %)</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Всего лизинговых платежей</dt>
                            <dd>{{ $money($result->totalLeasePayments) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                Удорожание за срок
                                <span class="rd-calc-result__note">в среднем {{ $percent($result->annualUdorozhaniePercent) }} в год</span>
                            </dt>
                            <dd>{{ $money($result->udorozhanie) }} ({{ $percent($result->udorozhaniePercent) }})</dd>
                        </div>
                        <div class="rd-calc-result__row rd-calc-result__row--total">
                            <dt>Всего выплат с авансом и выкупом</dt>
                            <dd>{{ $money($result->totalCost) }}</dd>
                        </div>
                    </dl>
                </section>

                @if ($comparison)
                    <section class="rd-static-page__card rd-calc-result rd-calc-compare" aria-labelledby="compare-title">
                        <h2 class="rd-calc-result__title" id="compare-title">Сравнение с автокредитом</h2>

                        <div class="rd-calc-compare__scroll">
                            <table class="rd-calc-compare__table">
                                <thead>
                                    <tr>
                                        <th scope="col">Показатель</th>
                                        <th scope="col">Кредит</th>
                                        <th scope="col">Лизинг</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <th scope="row">Взнос (аванс)</th>
                                        <td>{{ $money($comparison->advanceAmount) }}</td>
                                        <td>{{ $money($result->advanceAmount) }}</td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Платёж в месяц</th>
                                        <td>{{ $money($comparison->monthlyPayment) }}</td>
                                        <td>{{ $money($result->payment) }}</td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Всего выплат за срок</th>
                                        <td>{{ $money($comparison->totalCost) }}</td>
                                        <td>{{ $money($result->totalCost) }}</td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Переплата / удорожание</th>
                                        <td>{{ $money($comparison->overpay) }}<span class="rd-calc-compare__note">{{ $percent($comparison->overpay / $comparison->price * 100) }}</span></td>
                                        <td>{{ $money($result->udorozhanie) }}<span class="rd-calc-compare__note">{{ $percent($result->udorozhaniePercent) }}</span></td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Выкупной платёж</th>
                                        <td>—</td>
                                        <td>{{ $money($result->buyoutAmount) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <p class="rd-calc-result__note">
                            Автокредит рассчитан по ставке {{ $num($comparison->rate) }} % годовых с аннуитетными
                            платежами на тех же стоимости, взносе и сроке.
                        </p>
                    </section>
                @endif
            @endif

            <div class="rd-static-page__card">
                <div class="rd-static-page__prose">
                    <h2>Как считается лизинговый платёж</h2>
                    <p>Лизинговая компания покупает автомобиль и сдаёт его вам в финансовую аренду: вы платите
                        аванс, затем ежемесячные платежи, а в конце — выкупную стоимость, после чего машина
                        переходит в вашу собственность.</p>
                    <p>Платёж рассчитывается по аннуитетной формуле с учётом остаточной (выкупной) стоимости:
                        P = (S − B / (1 + r)<sup>n</sup>) × r / (1 − (1 + r)<sup>−n</sup>), где S — сумма
                        финансирования (стоимость минус аванс), B — выкупная стоимость, r — месячная ставка
                        (годовая / 12 / 100), n — число месяцев.</p>
                    <p><strong>Удорожание</strong> — это насколько все выплаты по договору (аванс + платежи + выкуп)
                        превышают стоимость автомобиля. Калькулятор показывает удорожание в рублях и в процентах
                        от стоимости за весь срок, а также в среднем за год.</p>
                    <p>Платежи по договору лизинга облагаются <strong>НДС</strong> (с 2026 года — 22 %). Если
                        ставка в вашем предложении указана без НДС, итог с НДС будет выше; для организаций на
                        ОСНО НДС принимается к вычету, поэтому сравнение с кредитом для юрлица выглядит иначе,
                        чем для физлица.</p>
                </div>
            </div>

            <div class="rd-static-page__card">
                <div class="rd-static-page__prose">
                    <h2>Частые вопросы</h2>
                    <details class="rd-calc-faq">
                        <summary>Чем лизинг отличается от автокредита?</summary>
                        <p>При лизинге собственником автомобиля до конца договора остаётся лизинговая компания,
                            а вы платите аванс и ежемесячные платежи; после выкупа машина переходит к вам. При
                            автокредите автомобиль сразу оформляется на вас и находится в залоге у банка.
                            Лизинг чаще выбирают ИП и организации, но он доступен и физлицам.</p>
                    </details>
                    <details class="rd-calc-faq">
                        <summary>Что такое удорожание и почему оно не равно ставке?</summary>
                        <p>Удорожание показывает, насколько сумма всех выплат (аванс, платежи и выкуп) больше
                            стоимости автомобиля — в рублях и процентах. Ставка финансирования — это цена денег
                            в годовых. Из-за аванса и выкупа удорожание за срок и ставка не совпадают: при
                            авансе 20 % и выкупе 10 % удорожание за три года будет меньше, чем ставка × 3.</p>
                    </details>
                    <details class="rd-calc-faq">
                        <summary>Учитывает ли калькулятор НДС, страховку и налоги?</summary>
                        <p>Нет. Расчёт показывает график по введённой ставке; НДС 22 %, КАСКО, регистрация и
                            налоговые эффекты (налог на прибыль, вычет НДС для организаций на ОСНО) в него не
                            заложены — их стоит уточнить у лизинговой компании и бухгалтера.</p>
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
                'name' => 'Калькулятор лизинга автомобиля',
                'url' => route('calculators.leasing'),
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
                        'name' => 'Чем лизинг отличается от автокредита?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'При лизинге собственником автомобиля до конца договора остаётся лизинговая компания, а после выкупа машина переходит к вам; при автокредите автомобиль сразу оформляется на вас и находится в залоге у банка.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Что такое удорожание и почему оно не равно ставке?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Удорожание показывает, насколько сумма всех выплат больше стоимости автомобиля; ставка финансирования — это цена денег в годовых. Из-за аванса и выкупа эти показатели не совпадают.',
                        ],
                    ],
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
        </script>
    @endpush
@endsection
