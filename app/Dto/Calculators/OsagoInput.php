<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

use InvalidArgumentException;

/**
 * Данные для расчёта ОСАГО (категории «B»/«BE», собственник — физическое лицо).
 */
final readonly class OsagoInput
{
    /**
     * @param string   $territory  Территория преимущественного использования в виде «индекс региона:индекс территории»
     * @param string   $kbmClass   Класс КБМ: «M», «0»…«13»
     * @param int      $ageBand    Возрастная группа водителя (0…7): 18–21, 22–24, 25–29, 30–34, 35–39, 40–49, 50–59, старше 59
     * @param int      $expBand    Группа стажа (0…7): менее 1 года, 1–2, 2–3, 3–5, 5–7, 7–10, 10–15, 15 лет и более
     * @param bool     $restricted Договор с условием управления только указанными водителями
     * @param float    $powerHp    Мощность двигателя, л. с.
     * @param int|null $seasonMonths Месяцев сезонного использования (3…9); null — круглый год
     */
    public function __construct(
        public string $territory,
        public string $kbmClass,
        public int $ageBand,
        public int $expBand,
        public bool $restricted,
        public float $powerHp,
        public ?int $seasonMonths = null,
    ) {
        if ($powerHp <= 0) {
            throw new InvalidArgumentException('Мощность должна быть больше нуля.');
        }

        if ($seasonMonths !== null && ($seasonMonths < 3 || $seasonMonths > 12)) {
            throw new InvalidArgumentException('Сезонное использование — от 3 до 12 месяцев.');
        }
    }
}
