<?php

namespace App\Services;

use Google\Analytics\Data\V1beta\Filter;
use Google\Analytics\Data\V1beta\Filter\StringFilter;
use Google\Analytics\Data\V1beta\Filter\StringFilter\MatchType;
use Google\Analytics\Data\V1beta\FilterExpression;
use Illuminate\Support\Facades\Log;
use Spatie\Analytics\Facades\Analytics;
use Spatie\Analytics\OrderBy;
use Spatie\Analytics\Period;

class GoogleAnalyticsService
{
    public function getDashboardData(): array
    {
        if (blank(config('analytics.property_id'))) {
            return [];
        }

        $credentials = config('analytics.service_account_credentials_json');
        if (!is_array($credentials) && (!is_string($credentials) || !is_file($credentials) || !is_readable($credentials))) {
            Log::warning('Google Analytics dashboard credentials are unavailable.');

            return [];
        }

        $reports = [
            'daily' => [$this->getAnalyticData(...), ['datesQuery', 'usersQuery', 'sessionQuery', 'hitsQuery']],
            'countries' => [$this->getAnalyticCountryData(...), ['countryQueryLabels', 'countryQueryData']],
            'cities' => [fn () => $this->getCityByCountry('Russia'), ['cityQueryLabels', 'cityQueryData']],
        ];

        $data = [];
        foreach ($reports as $name => [$fetch, $keys]) {
            try {
                $data += array_combine($keys, $fetch());
            } catch (\Exception $exception) {
                Log::warning('Google Analytics dashboard report failed.', [
                    'report' => $name,
                    'exception' => $exception::class,
                    'code' => $exception->getCode(),
                ]);
            }
        }

        return $data;
    }

    public function getAnalyticData(): array
    {
        $rows = Analytics::get(
            period: $this->currentMonth(),
            metrics: ['activeUsers', 'sessions', 'eventCount'],
            dimensions: ['date'],
            maxResults: 31,
            orderBy: [OrderBy::dimension('date', false)],
        );

        return [
            $rows->pluck('date')->map(fn ($date) => $date->toFormattedDateString())->all(),
            $rows->pluck('activeUsers')->map(fn ($count): int => (int) $count)->all(),
            $rows->pluck('sessions')->map(fn ($count): int => (int) $count)->all(),
            $rows->pluck('eventCount')->map(fn ($count): int => (int) $count)->all(),
        ];
    }

    public function getAnalyticCountryData(): array
    {
        $rows = Analytics::get(
            period: $this->currentMonth(),
            metrics: ['activeUsers'],
            dimensions: ['country'],
            orderBy: [OrderBy::metric('activeUsers', true)],
        );

        return [$rows->pluck('country')->all(), $rows->pluck('activeUsers')->map(fn ($count): int => (int) $count)->all()];
    }

    public function getCityByCountry(string $country): array
    {
        $filter = new FilterExpression([
            'filter' => new Filter([
                'field_name' => 'country',
                'string_filter' => new StringFilter([
                    'match_type' => MatchType::EXACT,
                    'value' => $country,
                ]),
            ]),
        ]);

        $rows = Analytics::get(
            period: $this->currentMonth(),
            metrics: ['activeUsers'],
            dimensions: ['city'],
            orderBy: [OrderBy::metric('activeUsers', true)],
            dimensionFilter: $filter,
        );

        return [$rows->pluck('city')->all(), $rows->pluck('activeUsers')->map(fn ($count): int => (int) $count)->all()];
    }

    private function currentMonth(): Period
    {
        return Period::create(now()->startOfMonth(), now());
    }
}
