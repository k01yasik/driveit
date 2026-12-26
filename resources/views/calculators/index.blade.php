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
                    <p>Онлайн-расчёты для автомобилистов: платежи при ввозе машины в Россию, утилизационный сбор,
                        транспортный налог по ставке вашего региона и ориентировочная стоимость полиса ОСАГО —
                        по ставкам 2026 года. Цифры справочные: таможня считает итог по документам на конкретный
                        автомобиль и курсу валют на дату декларации, а страховщик выбирает базовый тариф внутри
                        коридора Банка России.</p>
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
            </div>
        </article>
    </div>
@endsection
