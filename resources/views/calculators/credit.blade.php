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
                <span aria-current="page">Автокредит</span>
            </nav>

            <header class="rd-static-page__head">
                <h1>Калькулятор автокредита</h1>
                <p class="rd-static-page__lead">
                    Ежемесячный платёж, переплата и полная стоимость кредита: стоимость автомобиля,
                    первоначальный взнос, срок, ставка и тип платежей — аннуитетный или дифференцированный.
                </p>
            </header>

            <div class="rd-static-page__card">
                <form class="rd-calc" method="POST" action="{{ route('calculators.credit') }}" aria-label="Калькулятор автокредита">
                    @csrf

                    <div class="rd-calc__grid">
                        <div class="rd-field">
                            <label for="price">Стоимость автомобиля, ₽</label>
                            <input id="price" type="number" name="price" value="{{ $val('price') }}" min="50000" max="100000000"
                                   step="1000" inputmode="numeric" placeholder="1500000"
                                   @if ($errors->has('price')) aria-invalid="true" aria-describedby="price-error" @endif>
                            <p class="rd-field__hint">Цена автомобиля по договору купли-продажи.</p>
                            @if ($errors->has('price'))
                                <p class="rd-field__error" id="price-error" role="alert">{{ $errors->first('price') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="advance">Первоначальный взнос, %</label>
                            <input id="advance" type="number" name="advance" value="{{ $val('advance', '20') }}" min="0" max="90"
                                   step="any" inputmode="decimal" placeholder="20"
                                   @if ($errors->has('advance')) aria-invalid="true" aria-describedby="advance-error" @endif>
                            <p class="rd-field__hint">Доля стоимости, которую вы вносите сразу. Сумма в рублях — в результате расчёта.</p>
                            @if ($errors->has('advance'))
                                <p class="rd-field__error" id="advance-error" role="alert">{{ $errors->first('advance') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="term">Срок кредита, месяцев</label>
                            <input id="term" type="number" name="term" value="{{ $val('term', '60') }}" min="6" max="120"
                                   step="1" inputmode="numeric" placeholder="60"
                                   @if ($errors->has('term')) aria-invalid="true" aria-describedby="term-error" @endif>
                            <p class="rd-field__hint">От 6 до 120 месяцев — чем дольше срок, тем меньше платёж и больше переплата.</p>
                            @if ($errors->has('term'))
                                <p class="rd-field__error" id="term-error" role="alert">{{ $errors->first('term') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="rate">Ставка, % годовых</label>
                            <input id="rate" type="number" name="rate" value="{{ $val('rate') }}" min="0" max="60"
                                   step="any" inputmode="decimal" placeholder="20"
                                   @if ($errors->has('rate')) aria-invalid="true" aria-describedby="rate-error" @endif>
                            <p class="rd-field__hint">Номинальная ставка из кредитного договора, без страховок и комиссий.</p>
                            @if ($errors->has('rate'))
                                <p class="rd-field__error" id="rate-error" role="alert">{{ $errors->first('rate') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="payment_type">Тип платежей</label>
                            <select id="payment_type" name="payment_type" required
                                    @if ($errors->has('payment_type')) aria-invalid="true" aria-describedby="payment_type-error" @endif>
                                <option value="annuity" @selected($val('payment_type', 'annuity') === 'annuity')>Аннуитетный — равные платежи</option>
                                <option value="differentiated" @selected($val('payment_type') === 'differentiated')>Дифференцированный — платёж уменьшается</option>
                            </select>
                            <p class="rd-field__hint">Дифференцированный платёж в начале выше, но общая переплата меньше.</p>
                            @if ($errors->has('payment_type'))
                                <p class="rd-field__error" id="payment_type-error" role="alert">{{ $errors->first('payment_type') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="compare_rate">Ставка лизинга для сравнения, % (необязательно)</label>
                            <input id="compare_rate" type="number" name="compare_rate" value="{{ $val('compare_rate') }}" min="0" max="60"
                                   step="any" inputmode="decimal" placeholder="15"
                                   @if ($errors->has('compare_rate')) aria-invalid="true" aria-describedby="compare_rate-error" @endif>
                            <p class="rd-field__hint">Укажите ставку финансирования лизинга — в результате появится таблица сравнения кредита и лизинга.</p>
                            @if ($errors->has('compare_rate'))
                                <p class="rd-field__error" id="compare_rate-error" role="alert">{{ $errors->first('compare_rate') }}</p>
                            @endif
                        </div>

                        <div class="rd-field">
                            <label for="compare_buyout">Выкупная стоимость для лизинга, % (необязательно)</label>
                            <input id="compare_buyout" type="number" name="compare_buyout" value="{{ $val('compare_buyout', '0') }}" min="0" max="60"
                                   step="any" inputmode="decimal" placeholder="10"
                                   @if ($errors->has('compare_buyout')) aria-invalid="true" aria-describedby="compare_buyout-error" @endif>
                            <p class="rd-field__hint">Остаточная цена, которую вы платите в конце договора лизинга.</p>
                            @if ($errors->has('compare_buyout'))
                                <p class="rd-field__error" id="compare_buyout-error" role="alert">{{ $errors->first('compare_buyout') }}</p>
                            @endif
                        </div>
                    </div>

                    <button type="submit" class="rd-btn rd-btn--primary rd-calc__submit">Рассчитать</button>
                    <p class="rd-calc__disclaimer">
                        Расчёт носит справочный характер и не является офертой: банк считает платёж по своему графику
                        и включает в полную стоимость кредита (ПСК) страховки и комиссии, которые калькулятор не учитывает.
                    </p>
                </form>
            </div>

            @if ($result)
                @php
                    $money = fn (float $value): string => number_format((float) round($value), 0, ',', ' ') . ' ₽';
                    $num = fn (float $value): string => rtrim(rtrim(number_format($value, 2, ',', ''), '0'), ',');
                    $percent = fn (float $value): string => number_format($value, 2, ',', ' ') . ' %';
                    $comparisonPercent = fn (float $value): string => number_format($value, 2, ',', ' ');
                    $isDifferentiated = $result->type === \App\DTO\Calculators\CreditInput::DIFFERENTIATED;
                @endphp

                <section class="rd-static-page__card rd-calc-result" aria-labelledby="calc-result-title">
                    <h2 class="rd-calc-result__title" id="calc-result-title">Результат расчёта</h2>

                    @if ($isDifferentiated)
                        <p class="rd-calc-result__range">
                            Первый платёж: <strong><span class="rd-calc-result__sum">{{ $money($result->monthlyPayment) }}</span></strong>,
                            последний — <strong><span class="rd-calc-result__sum">{{ $money((float) $result->lastPayment) }}</span></strong>
                        </p>
                    @else
                        <p class="rd-calc-result__range">
                            Платёж в месяц: <strong><span class="rd-calc-result__sum">{{ $money($result->monthlyPayment) }}</span></strong>
                        </p>
                    @endif

                    <dl class="rd-calc-result__rows">
                        <div class="rd-calc-result__row">
                            <dt>Стоимость автомобиля</dt>
                            <dd>{{ $money($result->price) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Первоначальный взнос</dt>
                            <dd>{{ $money($result->advanceAmount) }} ({{ $num((float) $val('advance')) }} %)</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Сумма кредита</dt>
                            <dd>{{ $money($result->loanAmount) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>
                                Ставка и срок
                                <span class="rd-calc-result__note">{{ $isDifferentiated ? 'дифференцированные платежи' : 'аннуитетные платежи' }}</span>
                            </dt>
                            <dd>{{ $num($result->rate) }} % · {{ $result->termMonths }} мес.</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Переплата по процентам</dt>
                            <dd>{{ $money($result->overpay) }}</dd>
                        </div>
                        <div class="rd-calc-result__row">
                            <dt>Всего выплат по кредиту</dt>
                            <dd>{{ $money($result->totalPayments) }}</dd>
                        </div>
                        <div class="rd-calc-result__row rd-calc-result__row--total">
                            <dt>Всего с учётом взноса</dt>
                            <dd>{{ $money($result->totalCost) }}</dd>
                        </div>
                    </dl>
                </section>

                @if ($comparison)
                    <section class="rd-static-page__card rd-calc-result rd-calc-compare" aria-labelledby="compare-title">
                        <h2 class="rd-calc-result__title" id="compare-title">Сравнение с лизингом</h2>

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
                                        <td>{{ $money($result->advanceAmount) }}</td>
                                        <td>{{ $money($comparison->advanceAmount) }}</td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Платёж в месяц</th>
                                        <td>{{ $money($result->monthlyPayment) }}</td>
                                        <td>{{ $money($comparison->payment) }}</td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Всего выплат за срок</th>
                                        <td>{{ $money($result->totalCost) }}</td>
                                        <td>{{ $money($comparison->totalCost) }}</td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Переплата / удорожание</th>
                                        <td>{{ $money($result->overpay) }}<span class="rd-calc-compare__note">{{ $comparisonPercent($result->overpay / $result->price * 100) }} %</span></td>
                                        <td>{{ $money($comparison->udorozhanie) }}<span class="rd-calc-compare__note">{{ $comparisonPercent($comparison->udorozhaniePercent) }} %</span></td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Выкупной платёж</th>
                                        <td>—</td>
                                        <td>{{ $money($comparison->buyoutAmount) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <p class="rd-calc-result__note">
                            Лизинг рассчитан по ставке {{ $num($comparison->rate) }} % годовых и выкупу
                            {{ $num((float) $val('compare_buyout', '0')) }} % на тех же стоимости, взносе и сроке.
                            В лизинге платёж обычно включает НДС, а право собственности переходит после выкупа.
                        </p>
                    </section>
                @endif
            @endif

            <div class="rd-static-page__card">
                <div class="rd-static-page__prose">
                    <h2>Как считается платёж</h2>
                    <p>При <strong>аннуитетных</strong> платежах сумма каждый месяц одинаковая:
                        P = S × r / (1 − (1 + r)<sup>−n</sup>), где S — сумма кредита, r — месячная ставка
                        (годовая / 12 / 100), n — число месяцев. В начале срока в платеже больше процентов,
                        к концу — больше основного долга.</p>
                    <p>При <strong>дифференцированных</strong> платежах основной долг гасится равными долями
                        (S / n), а проценты начисляются на остаток. Первый платёж самый большой, последний —
                        самый маленький, а общая переплата ниже, чем при аннуитете.</p>
                    <p>Калькулятор считает по номинальной ставке из договора. <strong>Полная стоимость кредита
                        (ПСК)</strong> обычно выше: в неё входят обязательная страховка, комиссии и другие
                        платежи по условиям банка — их указывают в правом верхнем углу договора.</p>
                </div>
            </div>

            <div class="rd-static-page__card">
                <div class="rd-static-page__prose">
                    <h2>Частые вопросы</h2>
                    <details class="rd-calc-faq">
                        <summary>Чем аннуитетный платёж отличается от дифференцированного?</summary>
                        <p>Аннуитетный платёж не меняется весь срок — так проще планировать бюджет. Дифференцированный
                            платёж в начале выше, но снижается к концу, а переплата по нему меньше. Банки чаще
                            предлагают аннуитет, дифференцированный встречается реже.</p>
                    </details>
                    <details class="rd-calc-faq">
                        <summary>Почему реальная ставка выше указанной в калькуляторе?</summary>
                        <p>Калькулятор учитывает только проценты по кредиту. В полную стоимость кредита (ПСК)
                            входят обязательная страховка жизни и КАСКО, комиссии и другие услуги, если они
                            обязательны для получения ставки. Сравнивайте предложения банков по ПСК.</p>
                    </details>
                    <details class="rd-calc-faq">
                        <summary>Что выгоднее — автокредит или лизинг?</summary>
                        <p>Зависит от условий: лизинг обычно требует меньший аванс и не оформляет машину в
                            собственность до выкупа, а автокредит сразу делает вас собственником. Укажите
                            ставку лизинга в поле «для сравнения» — калькулятор построит таблицу с платежом,
                            общей суммой и удорожанием.</p>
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
                'name' => 'Калькулятор автокредита',
                'url' => route('calculators.credit'),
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
                        'name' => 'Чем аннуитетный платёж отличается от дифференцированного?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Аннуитетный платёж не меняется весь срок, дифференцированный в начале выше, но снижается к концу, а переплата по нему меньше.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Почему реальная ставка выше указанной в калькуляторе?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Калькулятор учитывает только проценты по кредиту; в полную стоимость кредита (ПСК) входят обязательная страховка, комиссии и другие услуги.',
                        ],
                    ],
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
        </script>
    @endpush
@endsection
