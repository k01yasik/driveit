<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTO\Calculators\CreditInput;
use App\DTO\Calculators\CustomsInput;
use App\DTO\Calculators\DiskComparisonInput;
use App\DTO\Calculators\DiskSizeInput;
use App\DTO\Calculators\FuelActualInput;
use App\DTO\Calculators\FuelTripInput;
use App\DTO\Calculators\GboInput;
use App\DTO\Calculators\ServiceInput;
use App\DTO\Calculators\OwnershipInput;
use App\DTO\Calculators\LeaseInput;
use App\DTO\Calculators\OsagoInput;
use App\DTO\Calculators\TireComparisonInput;
use App\DTO\Calculators\TireSizeInput;
use App\DTO\Calculators\TransportTaxInput;
use App\DTO\Calculators\UtilizationInput;
use App\Http\Requests\Calculators\CreditCalculationRequest;
use App\Http\Requests\Calculators\CustomsCalculationRequest;
use App\Http\Requests\Calculators\DiskCalculationRequest;
use App\Http\Requests\Calculators\FuelCalculationRequest;
use App\Http\Requests\Calculators\GboCalculationRequest;
use App\Http\Requests\Calculators\ServiceCalculationRequest;
use App\Http\Requests\Calculators\OwnershipCalculationRequest;
use App\Http\Requests\Calculators\LeaseCalculationRequest;
use App\Http\Requests\Calculators\OsagoCalculationRequest;
use App\Http\Requests\Calculators\TireCalculationRequest;
use App\Http\Requests\Calculators\TransportTaxCalculationRequest;
use App\Http\Requests\Calculators\UtilizationCalculationRequest;
use App\Services\Calculators\CreditCalculator;
use App\Services\Calculators\CustomsCalculator;
use App\Services\Calculators\DiskCalculator;
use App\Services\Calculators\FuelCalculator;
use App\Services\Calculators\GboCalculator;
use App\Services\Calculators\ServiceCalculator;
use App\Services\Calculators\OwnershipCalculator;
use App\Services\Calculators\LeaseCalculator;
use App\Services\Calculators\OsagoCalculator;
use App\Services\Calculators\TireCalculator;
use App\Services\Calculators\TransportTaxCalculator;
use App\Services\Calculators\UtilizationFeeCalculator;
use App\Services\SeoService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Публичные автомобильные калькуляторы: растаможка, утильсбор, транспортный налог, ОСАГО,
 * автокредит, лизинг, шины, диски, расход топлива, стоимость владения, ГБО и ТО.
 */
class CalculatorController extends Controller
{
    /** 1 кВт = 1,35962 л. с. — перевод для шкалы мощности утильсбора. */
    private const HP_PER_KW = 1.35962;

    /** 0,75 кВт = 1 л. с. — перевод для акциза (ст. 193 НК РФ). */
    private const KW_PER_HP_TAX = 0.75;

    /** Возрастные группы водителя для КВС (порядок строк таблицы Указания № 7204-У). */
    private const AGE_BANDS = [
        0 => '18–21 год',
        1 => '22–24 года',
        2 => '25–29 лет',
        3 => '30–34 года',
        4 => '35–39 лет',
        5 => '40–49 лет',
        6 => '50–59 лет',
        7 => 'старше 59 лет',
    ];

    /** Группы стажа вождения для КВС (порядок столбцов таблицы Указания № 7204-У). */
    private const EXP_BANDS = [
        0 => 'менее 1 года',
        1 => 'от 1 до 2 лет',
        2 => 'от 2 до 3 лет',
        3 => 'от 3 до 5 лет',
        4 => 'от 5 до 7 лет',
        5 => 'от 7 до 10 лет',
        6 => 'от 10 до 15 лет',
        7 => '15 лет и более',
    ];

    /** Сезонное использование: месяцев => подпись ('' — круглый год, КС = 1). */
    private const SEASONS = [
        '' => 'Круглый год (более 9 месяцев)',
        3 => '3 месяца',
        4 => '4 месяца',
        5 => '5 месяцев',
        6 => '6 месяцев',
        7 => '7 месяцев',
        8 => '8 месяцев',
        9 => '9 месяцев',
    ];

    public function __construct(
        private readonly SeoService $seoService,
        private readonly CustomsCalculator $customs,
        private readonly UtilizationFeeCalculator $utilization,
        private readonly TransportTaxCalculator $transportTax,
        private readonly OsagoCalculator $osago,
        private readonly CreditCalculator $credit,
        private readonly LeaseCalculator $lease,
        private readonly TireCalculator $tires,
        private readonly DiskCalculator $disks,
        private readonly FuelCalculator $fuel,
        private readonly OwnershipCalculator $ownership,
        private readonly GboCalculator $gbo,
        private readonly ServiceCalculator $service,
    ) {
    }

    public function index(Request $request): View
    {
        return view('calculators.index', [
            'seo' => $this->seoService->getSeoData($request),
        ]);
    }

    public function customs(CustomsCalculationRequest $request): View
    {
        $result = null;

        if ($request->isMethod('post')) {
            $data = $request->validated();
            $rates = $this->rates($data);
            $power = $this->power((float) $data['power'], (string) $data['power_unit']);

            $result = $this->customs->calculate(new CustomsInput(
                importer: (string) $data['importer'],
                engine: (string) $data['engine'],
                age: (string) $data['age'],
                volumeCc: $data['engine'] === 'ev' ? 0 : (int) $data['volume'],
                powerKw: $power['kw'],
                powerHp: $power['hp'],
                priceRub: $rates['price_rub'],
                priceEur: $rates['price_eur'],
                eurRate: $rates['eur_rate'],
            ));
        }

        return view('calculators.customs', [
            'seo' => $this->seoService->getSeoData($request),
            'result' => $result,
            'input' => $request->isMethod('post') ? $request->validated() : [],
        ]);
    }

    public function utilization(UtilizationCalculationRequest $request): View
    {
        $result = null;

        if ($request->isMethod('post')) {
            $data = $request->validated();
            $power = $this->power((float) $data['power'], (string) $data['power_unit']);
            $isEv = $data['engine'] === 'ev';

            $result = $this->utilization->calculate(new UtilizationInput(
                engine: $isEv ? UtilizationInput::ENGINE_EV : UtilizationInput::ENGINE_ICE,
                volumeCc: $isEv ? 0 : (int) $data['volume'],
                powerKw: $power['kw'],
                isNew: $data['age'] === 'lt3',
                personal: $data['importer'] === 'personal',
            ));
        }

        return view('calculators.utilization', [
            'seo' => $this->seoService->getSeoData($request),
            'result' => $result,
            'input' => $request->isMethod('post') ? $request->validated() : [],
        ]);
    }

    public function transportTax(TransportTaxCalculationRequest $request): View
    {
        $result = null;

        if ($request->isMethod('post')) {
            $data = $request->validated();

            $result = $this->transportTax->calculate(new TransportTaxInput(
                regionCode: (string) $data['region'],
                powerHp: (float) $data['power'],
                months: (int) $data['months'],
                multiplier: (float) $data['multiplier'],
            ));
        }

        return view('calculators.transport-tax', [
            'seo' => $this->seoService->getSeoData($request),
            'regions' => config('calculators.transport-tax.regions'),
            'year' => (int) config('calculators.transport-tax.year'),
            'result' => $result,
            'input' => $request->isMethod('post') ? $request->validated() : [],
        ]);
    }

    public function osago(OsagoCalculationRequest $request): View
    {
        $result = null;

        if ($request->isMethod('post')) {
            $data = $request->validated();
            $restricted = (bool) $data['restricted'];

            $result = $this->osago->calculate(new OsagoInput(
                territory: (string) $data['territory'],
                kbmClass: (string) $data['kbm_class'],
                ageBand: $restricted ? (int) $data['age_band'] : 0,
                expBand: $restricted ? (int) $data['exp_band'] : 0,
                restricted: $restricted,
                powerHp: (float) $data['power'],
                seasonMonths: isset($data['season']) && $data['season'] !== '' ? (int) $data['season'] : null,
            ));
        }

        return view('calculators.osago', [
            'seo' => $this->seoService->getSeoData($request),
            'territories' => config('calculators.osago.territories'),
            'kbm' => config('calculators.osago.kbm'),
            'ageBands' => self::AGE_BANDS,
            'expBands' => self::EXP_BANDS,
            'seasons' => self::SEASONS,
            'base' => config('calculators.osago.base'),
            'result' => $result,
            'input' => $request->isMethod('post') ? $request->validated() : [],
        ]);
    }

    public function credit(CreditCalculationRequest $request): View
    {
        $result = null;
        $comparison = null;

        if ($request->isMethod('post')) {
            $data = $request->validated();
            $result = $this->credit->calculate(new CreditInput(
                price: (float) $data['price'],
                advancePercent: (float) $data['advance'],
                termMonths: (int) $data['term'],
                rate: (float) $data['rate'],
                type: (string) $data['payment_type'],
            ));

            if (($data['compare_rate'] ?? null) !== null && $data['compare_rate'] !== '') {
                $comparison = $this->lease->calculate(new LeaseInput(
                    price: (float) $data['price'],
                    advancePercent: (float) $data['advance'],
                    termMonths: (int) $data['term'],
                    rate: (float) $data['compare_rate'],
                    buyoutPercent: (float) ($data['compare_buyout'] ?? 0),
                ));
            }
        }

        return view('calculators.credit', [
            'seo' => $this->seoService->getSeoData($request),
            'result' => $result,
            'comparison' => $comparison,
            'input' => $request->isMethod('post') ? $request->validated() : [],
        ]);
    }

    public function leasing(LeaseCalculationRequest $request): View
    {
        $result = null;
        $comparison = null;

        if ($request->isMethod('post')) {
            $data = $request->validated();
            $result = $this->lease->calculate(new LeaseInput(
                price: (float) $data['price'],
                advancePercent: (float) $data['advance'],
                termMonths: (int) $data['term'],
                rate: (float) $data['rate'],
                buyoutPercent: (float) $data['buyout'],
            ));

            if (($data['compare_rate'] ?? null) !== null && $data['compare_rate'] !== '') {
                $comparison = $this->credit->calculate(new CreditInput(
                    price: (float) $data['price'],
                    advancePercent: (float) $data['advance'],
                    termMonths: (int) $data['term'],
                    rate: (float) $data['compare_rate'],
                    type: CreditInput::ANNUITY,
                ));
            }
        }

        return view('calculators.leasing', [
            'seo' => $this->seoService->getSeoData($request),
            'result' => $result,
            'comparison' => $comparison,
            'input' => $request->isMethod('post') ? $request->validated() : [],
        ]);
    }

    public function tires(TireCalculationRequest $request): View
    {
        $result = null;

        if ($request->isMethod('post')) {
            $data = $request->validated();

            $result = $this->tires->compare(new TireComparisonInput(
                stock: new TireSizeInput((float) $data['stock_width'], (float) $data['stock_aspect'], (float) $data['stock_diameter']),
                new: new TireSizeInput((float) $data['new_width'], (float) $data['new_aspect'], (float) $data['new_diameter']),
            ));
        }

        return view('calculators.tires', [
            'seo' => $this->seoService->getSeoData($request),
            'maxDeviation' => (float) config('calculators.tires.max_diameter_deviation_percent', 3.0),
            'result' => $result,
            'input' => $request->isMethod('post') ? $request->validated() : [],
        ]);
    }

    public function disks(DiskCalculationRequest $request): View
    {
        $result = null;

        if ($request->isMethod('post')) {
            $data = $request->validated();

            $result = $this->disks->compare(new DiskComparisonInput(
                stock: $this->disk($data, 'stock'),
                new: $this->disk($data, 'new'),
            ));
        }

        return view('calculators.disks', [
            'seo' => $this->seoService->getSeoData($request),
            'maxOuterShift' => (float) config('calculators.disks.max_outer_shift_mm', 10.0),
            'maxInnerShift' => (float) config('calculators.disks.max_inner_shift_mm', 10.0),
            'result' => $result,
            'input' => $request->isMethod('post') ? $request->validated() : [],
        ]);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function disk(array $data, string $prefix): DiskSizeInput
    {
        [$holes, $circle] = $this->parsePcd((string) $data[$prefix . '_pcd']);

        return new DiskSizeInput(
            widthJ: (float) $data[$prefix . '_j'],
            et: (float) $data[$prefix . '_et'],
            diameter: (float) $data[$prefix . '_d'],
            pcdHoles: $holes,
            pcdCircle: $circle,
            centerBore: (float) $data[$prefix . '_dia'],
        );
    }

    /**
     * Разбирает разболтовку «5x114.3» (допустимы «х», «×», «*», десятичная запятая).
     *
     * @return array{0: int, 1: float}
     */
    private function parsePcd(string $value): array
    {
        if (! preg_match(DiskCalculationRequest::PCD_PATTERN, $value, $matches)) {
            throw new \InvalidArgumentException('Не удалось разобрать разболтовку: ' . $value);
        }

        return [(int) $matches[1], (float) str_replace(',', '.', $matches[2])];
    }

    public function fuel(FuelCalculationRequest $request): View
    {
        $mode = 'trip';
        $trip = null;
        $actual = null;

        if ($request->isMethod('post')) {
            $data = $request->validated();
            $mode = (string) $data['mode'];

            if ($mode === 'actual') {
                $actual = $this->fuel->actual(new FuelActualInput(
                    distance: (float) $data['actual_distance'],
                    liters: (float) $data['actual_liters'],
                    price: (float) $data['actual_price'],
                ));
            } else {
                $trip = $this->fuel->trip(new FuelTripInput(
                    consumption: (float) $data['trip_consumption'],
                    price: (float) $data['trip_price'],
                    distance: (float) $data['trip_distance'],
                ));
            }
        }

        return view('calculators.fuel', [
            'seo' => $this->seoService->getSeoData($request),
            'mode' => $mode,
            'trip' => $trip,
            'actual' => $actual,
            'input' => $request->isMethod('post') ? $request->validated() : [],
        ]);
    }

    public function ownership(OwnershipCalculationRequest $request): View
    {
        $result = null;

        if ($request->isMethod('post')) {
            $data = $request->validated();

            $result = $this->ownership->calculate(new OwnershipInput(
                price: (float) $data['price'],
                years: (int) $data['years'],
                annualKm: (float) $data['annual_km'],
                consumption: (float) $data['consumption'],
                fuelPrice: (float) $data['fuel_price'],
                residualPercent: (float) $data['residual'],
                insurancePerYear: (float) $data['insurance'],
                servicePerYear: (float) $data['service'],
                otherPerYear: (float) $data['other'],
            ));
        }

        return view('calculators.ownership', [
            'seo' => $this->seoService->getSeoData($request),
            'result' => $result,
            'input' => $request->isMethod('post') ? $request->validated() : [],
        ]);
    }

    public function gbo(GboCalculationRequest $request): View
    {
        $result = null;

        if ($request->isMethod('post')) {
            $data = $request->validated();

            $result = $this->gbo->calculate(new GboInput(
                consumptionPetrol: (float) $data['petrol_consumption'],
                pricePetrol: (float) $data['petrol_price'],
                consumptionGas: (float) $data['gas_consumption'],
                priceGas: (float) $data['gas_price'],
                installCost: (float) $data['install_cost'],
                annualKm: (float) $data['annual_km'],
                servicePerYear: (float) $data['service'],
                years: (int) $data['years'],
            ));
        }

        return view('calculators.gbo', [
            'seo' => $this->seoService->getSeoData($request),
            'maxPaybackMonths' => (float) config('calculators.gbo.max_payback_months', 60),
            'result' => $result,
            'input' => $request->isMethod('post') ? $request->validated() : [],
        ]);
    }

    public function service(ServiceCalculationRequest $request): View
    {
        $result = null;

        if ($request->isMethod('post')) {
            $data = $request->validated();

            $result = $this->service->calculate(new ServiceInput(
                intervalKm: (float) $data['interval'],
                serviceCost: (float) $data['service_cost'],
                annualKm: (float) $data['annual_km'],
                years: (int) $data['years'],
                extraPerYear: (float) $data['extra'],
            ));
        }

        return view('calculators.service', [
            'seo' => $this->seoService->getSeoData($request),
            'result' => $result,
            'input' => $request->isMethod('post') ? $request->validated() : [],
        ]);
    }

    /**
     * Переводит цену и курсы в рубли и евро.
     *
     * @param array<string, mixed> $data
     * @return array{price_rub: float, price_eur: float, eur_rate: float}
     */
    private function rates(array $data): array
    {
        $currency = (string) $data['currency'];
        $price = (float) $data['price'];

        if ($currency === 'RUB') {
            $priceRub = $price;
            $eurRate = (float) $data['eur_rate'];
            $priceEur = $priceRub / $eurRate;
        } else {
            $rate = (float) $data['rate'];
            $priceRub = $price * $rate;
            $eurRate = $currency === 'EUR' ? $rate : (float) $data['eur_rate'];
            $priceEur = $currency === 'EUR' ? $price : $priceRub / $eurRate;
        }

        return ['price_rub' => $priceRub, 'price_eur' => $priceEur, 'eur_rate' => $eurRate];
    }

    /**
     * @return array{kw: float, hp: float}
     */
    private function power(float $value, string $unit): array
    {
        if ($unit === 'kw') {
            return ['kw' => round($value, 2), 'hp' => round($value / self::KW_PER_HP_TAX, 2)];
        }

        return ['kw' => round($value / self::HP_PER_KW, 2), 'hp' => $value];
    }
}
