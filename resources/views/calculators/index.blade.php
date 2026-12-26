@extends('layouts.rd', ['hideHero' => true])

@section('content')
    <div class="rd-container">
        <article class="rd-static-page">
            <nav class="rd-friends-crumbs" aria-label="Навигация">
                <a href="{{ route('page.home') }}">Главная</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Калькуляторы</span>
            </nav>

            <header class="rd-static-page__head">
                <h1>Автомобильные калькуляторы</h1>
            </header>

            <div class="rd-static-page__card">
                <div class="rd-static-page__prose">
                    <p>Онлайн-расчёты для автомобилистов по ставкам 2026 года: платежи при ввозе машины в Россию
                        и утилизационный сбор, транспортный налог по ставке вашего региона, ориентировочная
                        стоимость полиса ОСАГО, а также автокредит и лизинг. Цифры справочные: таможня считает итог
                        по документам на конкретный автомобиль и курсу валют на дату декларации, страховщик выбирает
                        базовый тариф внутри коридора Банка России, а банк — по своему графику платежей.</p>
                </div>
            </div>

            <div class="rd-calc-list">
                <a class="rd-calc-card" href="{{ route('calculators.customs') }}">
                    <span class="rd-calc-card__icon" aria-hidden="true"><x-rd.icon name="car" /></span>
                    <span class="rd-calc-card__body">
                        <strong class="rd-calc-card__title">Калькулятор растаможки</strong>
                        <span class="rd-calc-card__text">Пошлина, акциз, НДС, сбор за таможенные операции и утильсбор —
                            итоговая сумма платежей при ввозе автомобиля.</span>
                    </span>
                    <span class="rd-calc-card__arrow" aria-hidden="true"><x-rd.icon name="chevron-right" /></span>
                </a>

                <a class="rd-calc-card" href="{{ route('calculators.utilization') }}">
                    <span class="rd-calc-card__icon" aria-hidden="true"><x-rd.icon name="doc" /></span>
                    <span class="rd-calc-card__body">
                        <strong class="rd-calc-card__title">Калькулятор утильсбора</strong>
                        <span class="rd-calc-card__text">Коэффициент и сумма сбора для ДВС, гибридов и электромобилей —
                            с учётом мощности, объёма и возраста.</span>
                    </span>
                    <span class="rd-calc-card__arrow" aria-hidden="true"><x-rd.icon name="chevron-right" /></span>
                </a>

                <a class="rd-calc-card" href="{{ route('calculators.transport-tax') }}">
                    <span class="rd-calc-card__icon" aria-hidden="true"><x-rd.icon name="calendar" /></span>
                    <span class="rd-calc-card__body">
                        <strong class="rd-calc-card__title">Калькулятор транспортного налога</strong>
                        <span class="rd-calc-card__text">Ставка вашего региона, мощность, месяцы владения и повышающий
                            коэффициент для автомобилей от 10 млн ₽.</span>
                    </span>
                    <span class="rd-calc-card__arrow" aria-hidden="true"><x-rd.icon name="chevron-right" /></span>
                </a>

                <a class="rd-calc-card" href="{{ route('calculators.osago') }}">
                    <span class="rd-calc-card__icon" aria-hidden="true"><x-rd.icon name="doc" /></span>
                    <span class="rd-calc-card__body">
                        <strong class="rd-calc-card__title">Калькулятор ОСАГО</strong>
                        <span class="rd-calc-card__text">Ориентировочная стоимость полиса по тарифам Банка России:
                            территория, КБМ, возраст и стаж, мощность, сезон.</span>
                    </span>
                    <span class="rd-calc-card__arrow" aria-hidden="true"><x-rd.icon name="chevron-right" /></span>
                </a>

                <a class="rd-calc-card" href="{{ route('calculators.credit') }}">
                    <span class="rd-calc-card__icon" aria-hidden="true"><x-rd.icon name="star" /></span>
                    <span class="rd-calc-card__body">
                        <strong class="rd-calc-card__title">Калькулятор автокредита</strong>
                        <span class="rd-calc-card__text">Платёж, переплата и полная стоимость кредита — аннуитетные
                            или дифференцированные платежи.</span>
                    </span>
                    <span class="rd-calc-card__arrow" aria-hidden="true"><x-rd.icon name="chevron-right" /></span>
                </a>

                <a class="rd-calc-card" href="{{ route('calculators.leasing') }}">
                    <span class="rd-calc-card__icon" aria-hidden="true"><x-rd.icon name="tag" /></span>
                    <span class="rd-calc-card__body">
                        <strong class="rd-calc-card__title">Калькулятор лизинга</strong>
                        <span class="rd-calc-card__text">Лизинговый платёж, сумма выплат и удорожание за срок —
                            с авансом и выкупной стоимостью.</span>
                    </span>
                    <span class="rd-calc-card__arrow" aria-hidden="true"><x-rd.icon name="chevron-right" /></span>
                </a>

                <a class="rd-calc-card" href="{{ route('calculators.tires') }}">
                    <span class="rd-calc-card__icon" aria-hidden="true"><x-rd.icon name="gear" /></span>
                    <span class="rd-calc-card__body">
                        <strong class="rd-calc-card__title">Калькулятор шин</strong>
                        <span class="rd-calc-card__text">Сравнение двух размеров шин: диаметр, клиренс, спидометр
                            и рекомендуемая ширина диска.</span>
                    </span>
                    <span class="rd-calc-card__arrow" aria-hidden="true"><x-rd.icon name="chevron-right" /></span>
                </a>

                <a class="rd-calc-card" href="{{ route('calculators.disks') }}">
                    <span class="rd-calc-card__icon" aria-hidden="true"><x-rd.icon name="wrench" /></span>
                    <span class="rd-calc-card__body">
                        <strong class="rd-calc-card__title">Калькулятор дисков</strong>
                        <span class="rd-calc-card__text">Смещение колеса при смене диска, колея, проверка
                            разболтовки и подбор ширины шин.</span>
                    </span>
                    <span class="rd-calc-card__arrow" aria-hidden="true"><x-rd.icon name="chevron-right" /></span>
                </a>

                <a class="rd-calc-card" href="{{ route('calculators.fuel') }}">
                    <span class="rd-calc-card__icon" aria-hidden="true"><x-rd.icon name="fire" /></span>
                    <span class="rd-calc-card__body">
                        <strong class="rd-calc-card__title">Калькулятор расхода топлива</strong>
                        <span class="rd-calc-card__text">Стоимость поездки по расходу и цене топлива и фактический
                            расход по заправке.</span>
                    </span>
                    <span class="rd-calc-card__arrow" aria-hidden="true"><x-rd.icon name="chevron-right" /></span>
                </a>

                <a class="rd-calc-card" href="{{ route('calculators.ownership') }}">
                    <span class="rd-calc-card__icon" aria-hidden="true"><x-rd.icon name="clock" /></span>
                    <span class="rd-calc-card__body">
                        <strong class="rd-calc-card__title">Калькулятор стоимости владения</strong>
                        <span class="rd-calc-card__text">Топливо, страховка, ТО, налог и амортизация — расходы за год,
                            за срок и на километр.</span>
                    </span>
                    <span class="rd-calc-card__arrow" aria-hidden="true"><x-rd.icon name="chevron-right" /></span>
                </a>

                <a class="rd-calc-card" href="{{ route('calculators.gbo') }}">
                    <span class="rd-calc-card__icon" aria-hidden="true"><x-rd.icon name="fire" /></span>
                    <span class="rd-calc-card__body">
                        <strong class="rd-calc-card__title">Калькулятор окупаемости ГБО</strong>
                        <span class="rd-calc-card__text">Экономия на газе, срок окупаемости установки и выгода
                            за срок владения.</span>
                    </span>
                    <span class="rd-calc-card__arrow" aria-hidden="true"><x-rd.icon name="chevron-right" /></span>
                </a>

                <a class="rd-calc-card" href="{{ route('calculators.service') }}">
                    <span class="rd-calc-card__icon" aria-hidden="true"><x-rd.icon name="wrench" /></span>
                    <span class="rd-calc-card__body">
                        <strong class="rd-calc-card__title">Калькулятор стоимости ТО</strong>
                        <span class="rd-calc-card__text">Плановые обслуживания по интервалу и внеплановый ремонт —
                            за год, за срок и на километр.</span>
                    </span>
                    <span class="rd-calc-card__arrow" aria-hidden="true"><x-rd.icon name="chevron-right" /></span>
                </a>
            </div>
        </article>
    </div>
@endsection
