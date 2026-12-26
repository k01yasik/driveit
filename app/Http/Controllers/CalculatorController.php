<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTO\Calculators\CustomsInput;
use App\DTO\Calculators\UtilizationInput;
use App\Http\Requests\Calculators\CustomsCalculationRequest;
use App\Http\Requests\Calculators\UtilizationCalculationRequest;
use App\Services\Calculators\CustomsCalculator;
use App\Services\Calculators\UtilizationFeeCalculator;
use App\Services\SeoService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Публичные автомобильные калькуляторы: растаможка и утильсбор.
 */
class CalculatorController extends Controller
{
    /** 1 кВт = 1,35962 л. с. — перевод для шкалы мощности утильсбора. */
    private const HP_PER_KW = 1.35962;

    /** 0,75 кВт = 1 л. с. — перевод для акциза (ст. 193 НК РФ). */
    private const KW_PER_HP_TAX = 0.75;

    public function __construct(
        private readonly SeoService $seoService,
        private readonly CustomsCalculator $customs,
        private readonly UtilizationFeeCalculator $utilization,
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
