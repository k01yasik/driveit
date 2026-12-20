<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Analytics\Facades\Analytics;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();
        $user = User::factory()->create(['email_verified_at' => now()]);
        DB::table('profiles')->insert(['user_id' => $user->id, 'avatar' => '/avatar.png', 'public' => true]);
        $user->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($user);
        Analytics::swap(\Mockery::mock(\Spatie\Analytics\Analytics::class));
    }

    public function test_dashboard_renders_attendance_chart_from_ga4_and_uses_active_users_for_geography(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 29));
        $this->configureAnalytics();

        $dailyRows = collect();
        for ($i = 0; $i < 14; $i++) {
            $dailyRows->push([
                'date' => now()->subDays(13 - $i),
                'activeUsers' => (string) (10 + $i),
                'sessions' => (string) (20 + $i),
                'eventCount' => (string) (30 + $i),
            ]);
        }

        Analytics::shouldReceive('get')->once()
            ->withArgs(function ($period, $metrics, $dimensions, $limit, $orders) {
                return $period->startDate->format('Y-m-d') === '2026-11-01'
                    && $period->endDate->format('Y-m-d') === '2026-11-29'
                    && $metrics === ['activeUsers', 'sessions', 'eventCount']
                    && $dimensions === ['date']
                    && $limit === 31 && !$orders[0]->getDesc();
            })->andReturn($dailyRows);
        Analytics::shouldReceive('get')->once()
            ->withArgs(fn ($period, $metrics, $dimensions) => $metrics === ['activeUsers'] && $dimensions === ['country'])
            ->andReturn(collect([['country' => 'Test country', 'activeUsers' => '4']]));
        Analytics::shouldReceive('get')->once()
            ->withArgs(function ($period, $metrics, $dimensions, $limit, $orders, $offset, $filter) {
                return $metrics === ['activeUsers'] && $dimensions === ['city']
                    && $filter->getFilter()->getFieldName() === 'country'
                    && $filter->getFilter()->getStringFilter()->getValue() === 'Russia';
            })->andReturn(collect([['city' => 'Test city', 'activeUsers' => '3']]));

        $this->get(route('admin.index'))->assertOk()
            ->assertViewHas('analytics', [
                'datesQuery' => $dailyRows->pluck('date')->map(fn ($date) => $date->toFormattedDateString())->all(),
                'usersQuery' => $dailyRows->pluck('activeUsers')->map(fn ($count): int => (int) $count)->all(),
                'sessionQuery' => $dailyRows->pluck('sessions')->map(fn ($count): int => (int) $count)->all(),
                'hitsQuery' => $dailyRows->pluck('eventCount')->map(fn ($count): int => (int) $count)->all(),
                'countryQueryLabels' => ['Test country'], 'countryQueryData' => [4],
                'cityQueryLabels' => ['Test city'], 'cityQueryData' => [3],
            ])
            ->assertViewHas('attendance', function (array $attendance): bool {
                return $attendance['current'] === [17, 18, 19, 20, 21, 22, 23]
                    && $attendance['previous'] === [10, 11, 12, 13, 14, 15, 16]
                    && $attendance['labels'][6] === '29 ноя';
            })
            ->assertSee('Посещаемость')
            ->assertSee('На модерации')
            ->assertSee('Последние публикации')
            ->assertSee('Новые комментарии')
            ->assertSee('29 ноя')
            ->assertDontSee('id="usersChart"', false)
            ->assertDontSee('id="postChart"', false)
            ->assertDontSee('id="countryChart"', false)
            ->assertDontSee('id="cityChart"', false);
    }

    public function test_one_failed_report_does_not_break_the_dashboard_or_other_reports(): void
    {
        $this->configureAnalytics();
        Log::spy();
        Analytics::shouldReceive('get')->once()
            ->withArgs(fn ($period, $metrics, $dimensions) => $dimensions === ['date'])
            ->andThrow(new \RuntimeException('API unavailable'));
        Analytics::shouldReceive('get')->once()
            ->withArgs(fn ($period, $metrics, $dimensions) => $dimensions === ['country'])
            ->andReturn(collect([['country' => 'Test country', 'activeUsers' => 2]]));
        Analytics::shouldReceive('get')->once()
            ->withArgs(fn ($period, $metrics, $dimensions) => $dimensions === ['city'])
            ->andReturn(collect());

        $this->get(route('admin.index'))->assertOk()
            ->assertViewHas('attendance', function (array $attendance): bool {
                return $attendance['current'] === [2600, 2850, 2520, 3650, 3350, 4100, 4870];
            })
            ->assertSee('Посещаемость')
            ->assertSee('На модерации')
            ->assertSee('2 600')
            ->assertSee('14 дек');
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_dashboard_works_without_a_configured_property_or_credentials_file(): void
    {
        Analytics::shouldReceive('get')->never();
        config(['analytics.property_id' => null]);
        $this->get(route('admin.index'))->assertOk()
            ->assertViewHas('analytics', [])
            ->assertSee('Посещаемость')
            ->assertSee('2 600');

        config([
            'analytics.property_id' => '123456789',
            'analytics.service_account_credentials_json' => storage_path('missing-analytics-credentials.json'),
        ]);
        $this->get(route('admin.index'))->assertOk()
            ->assertViewHas('analytics', [])
            ->assertSee('Посещаемость')
            ->assertSee('2 600');
    }

    private function configureAnalytics(): void
    {
        config([
            'analytics.property_id' => '123456789',
            'analytics.service_account_credentials_json' => [],
        ]);
    }
}
