<?php

namespace Tests\Feature;

use App\Services\GoogleAnalyticsService;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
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

    public function test_service_queries_ga4_for_the_requested_period_and_previous_period(): void
    {
        $this->travelTo(Carbon::parse('2026-12-20 15:00:00'));
        $this->configureAnalytics();

        $this->mockGaQueries([
            'current_daily' => collect([
                ['date' => Carbon::parse('2026-12-14'), 'activeUsers' => 40, 'screenPageViews' => 140, 'sessions' => 60],
                ['date' => Carbon::parse('2026-12-20'), 'activeUsers' => 100, 'screenPageViews' => 400, 'sessions' => 150],
            ]),
            'previous_daily' => collect([
                ['date' => Carbon::parse('2026-12-07'), 'activeUsers' => 10],
                ['date' => Carbon::parse('2026-12-13'), 'activeUsers' => 70],
            ]),
            'current_totals' => collect([[ 'activeUsers' => 300, 'screenPageViews' => 1200, 'sessions' => 450, 'averageSessionDuration' => 222.4 ]]),
            'previous_totals' => collect([[ 'activeUsers' => 200, 'screenPageViews' => 1000, 'sessions' => 400, 'averageSessionDuration' => 200.0 ]]),
            'sources' => collect([
                ['sessionDefaultChannelGroup' => 'Organic Search', 'sessions' => 460],
                ['sessionDefaultChannelGroup' => 'Direct', 'sessions' => 260],
            ]),
            'devices' => collect([
                ['deviceCategory' => 'mobile', 'sessions' => 680],
                ['deviceCategory' => 'desktop', 'sessions' => 270],
            ]),
            'pages' => collect([
                ['pagePath' => '/posts/bmw-e46', 'screenPageViews' => 500],
            ]),
        ]);

        $data = app(GoogleAnalyticsService::class)->getDashboardData(
            Carbon::parse('2026-12-14 00:00:00'),
            Carbon::parse('2026-12-20 23:59:59'),
        );

        $this->assertSame(['2026-12-14', '2026-12-20'], $data['datesQuery']);
        $this->assertSame([40, 100], $data['usersQuery']);
        $this->assertSame([140, 400], $data['viewsQuery']);
        $this->assertSame([60, 150], $data['sessionsQuery']);
        $this->assertSame([10, 70], $data['previousUsersQuery']);
        $this->assertSame(['users' => 300, 'views' => 1200, 'sessions' => 450, 'avgDuration' => 222.4], $data['current']);
        $this->assertSame(['users' => 200, 'views' => 1000, 'sessions' => 400, 'avgDuration' => 200.0], $data['previous']);
        $this->assertSame([
            ['label' => 'Organic Search', 'value' => 460],
            ['label' => 'Direct', 'value' => 260],
        ], $data['sourcesQuery']);
        $this->assertSame([
            ['label' => 'mobile', 'value' => 680],
            ['label' => 'desktop', 'value' => 270],
        ], $data['devicesQuery']);
        $this->assertSame([['path' => '/posts/bmw-e46', 'value' => 500]], $data['pagesQuery']);
    }

    public function test_one_failed_report_does_not_break_the_other_reports(): void
    {
        $this->travelTo(Carbon::parse('2026-12-20 15:00:00'));
        $this->configureAnalytics();
        Log::spy();

        Analytics::shouldReceive('get')->once()
            ->withArgs(fn ($period, $metrics, $dimensions) => $dimensions === ['date']
                && $metrics === ['activeUsers', 'screenPageViews', 'sessions'])
            ->andThrow(new \RuntimeException('API unavailable'));
        Analytics::shouldReceive('get')->once()
            ->withArgs(fn ($period, $metrics, $dimensions) => $dimensions === ['date']
                && $metrics === ['activeUsers'])
            ->andReturn(collect([['date' => Carbon::parse('2026-12-07'), 'activeUsers' => 5]]));
        Analytics::shouldReceive('get')
            ->withArgs(fn ($period, $metrics, $dimensions) => $dimensions === [])
            ->andReturn(collect([[ 'activeUsers' => 300, 'screenPageViews' => 1200, 'sessions' => 450, 'averageSessionDuration' => 222.0 ]]));
        Analytics::shouldReceive('get')
            ->withArgs(fn ($period, $metrics, $dimensions) => $dimensions === ['sessionDefaultChannelGroup'])
            ->andReturn(collect());
        Analytics::shouldReceive('get')
            ->withArgs(fn ($period, $metrics, $dimensions) => $dimensions === ['deviceCategory'])
            ->andReturn(collect());
        Analytics::shouldReceive('get')
            ->withArgs(fn ($period, $metrics, $dimensions) => $dimensions === ['pagePath'])
            ->andReturn(collect());

        $data = app(GoogleAnalyticsService::class)->getDashboardData(
            Carbon::parse('2026-12-14 00:00:00'),
            Carbon::parse('2026-12-20 23:59:59'),
        );

        $this->assertSame([], $data['datesQuery']);
        $this->assertSame(300, $data['current']['users']);
        $this->assertSame(1200, $data['current']['views']);
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_dashboard_renders_attendance_chart_from_ga4_without_demo_fallback(): void
    {
        $this->travelTo(Carbon::parse('2026-12-20 15:00:00'));
        $this->configureAnalytics();

        $this->mockGaQueries([
            'current_daily' => collect([
                ['date' => Carbon::parse('2026-12-14'), 'activeUsers' => 40, 'screenPageViews' => 140, 'sessions' => 60],
                ['date' => Carbon::parse('2026-12-20'), 'activeUsers' => 100, 'screenPageViews' => 400, 'sessions' => 150],
            ]),
            'previous_daily' => collect([
                ['date' => Carbon::parse('2026-12-07'), 'activeUsers' => 10],
                ['date' => Carbon::parse('2026-12-13'), 'activeUsers' => 70],
            ]),
            'current_totals' => collect([[ 'activeUsers' => 300, 'screenPageViews' => 1200, 'sessions' => 450, 'averageSessionDuration' => 222.0 ]]),
            'previous_totals' => collect([[ 'activeUsers' => 200, 'screenPageViews' => 1000, 'sessions' => 400, 'averageSessionDuration' => 200.0 ]]),
            'sources' => collect(),
            'devices' => collect(),
            'pages' => collect(),
        ]);

        $this->get(route('admin.index'))->assertOk()
            ->assertViewHas('analytics', function (array $analytics): bool {
                return ($analytics['datesQuery'] ?? null) === ['2026-12-14', '2026-12-20']
                    && ($analytics['usersQuery'] ?? null) === [40, 100];
            })
            ->assertViewHas('attendance', function (array $attendance): bool {
                return $attendance['current'] === [40, 100]
                    && $attendance['previous'] === [10, 70]
                    && $attendance['labels'] === ['14 дек', '20 дек'];
            })
            ->assertSee('Посещаемость')
            ->assertSee('14 дек')
            ->assertSee('20 дек')
            ->assertDontSee('2 600')
            ->assertDontSee('4 870');
    }

    public function test_dashboard_works_without_a_configured_property_or_credentials_file(): void
    {
        Analytics::shouldReceive('get')->never();
        config(['analytics.property_id' => null]);
        $this->get(route('admin.index'))->assertOk()
            ->assertViewHas('analytics', [])
            ->assertSee('Посещаемость')
            ->assertSee('Нет данных Google Analytics')
            ->assertDontSee('2 600');

        config([
            'analytics.property_id' => '123456789',
            'analytics.service_account_credentials_json' => storage_path('missing-analytics-credentials.json'),
        ]);
        $this->get(route('admin.index'))->assertOk()
            ->assertViewHas('analytics', [])
            ->assertSee('Посещаемость')
            ->assertSee('Нет данных Google Analytics')
            ->assertDontSee('2 600');
    }

    /**
     * @param array<string, \Illuminate\Support\Collection> $rows
     */
    private function mockGaQueries(array $rows): void
    {
        Analytics::shouldReceive('get')->once()
            ->withArgs(function ($period, $metrics, $dimensions, $limit, $orders) {
                return $period->startDate->format('Y-m-d') === '2026-12-14'
                    && $period->endDate->format('Y-m-d') === '2026-12-20'
                    && $metrics === ['activeUsers', 'screenPageViews', 'sessions']
                    && $dimensions === ['date']
                    && $limit === 100 && !$orders[0]->getDesc();
            })->andReturn($rows['current_daily']);

        Analytics::shouldReceive('get')->once()
            ->withArgs(function ($period, $metrics, $dimensions, $limit, $orders) {
                return $period->startDate->format('Y-m-d') === '2026-12-07'
                    && $period->endDate->format('Y-m-d') === '2026-12-13'
                    && $metrics === ['activeUsers']
                    && $dimensions === ['date']
                    && $limit === 100 && !$orders[0]->getDesc();
            })->andReturn($rows['previous_daily']);

        Analytics::shouldReceive('get')->once()
            ->withArgs(function ($period, $metrics, $dimensions, $limit, $orders) {
                return $period->startDate->format('Y-m-d') === '2026-12-14'
                    && $metrics === ['activeUsers', 'screenPageViews', 'sessions', 'averageSessionDuration']
                    && $dimensions === [];
            })->andReturn($rows['current_totals']);

        Analytics::shouldReceive('get')->once()
            ->withArgs(function ($period, $metrics, $dimensions, $limit, $orders) {
                return $period->startDate->format('Y-m-d') === '2026-12-07'
                    && $metrics === ['activeUsers', 'screenPageViews', 'sessions', 'averageSessionDuration']
                    && $dimensions === [];
            })->andReturn($rows['previous_totals']);

        Analytics::shouldReceive('get')->once()
            ->withArgs(fn ($period, $metrics, $dimensions, $limit, $orders) => $metrics === ['sessions']
                && $dimensions === ['sessionDefaultChannelGroup']
                && $orders[0]->getDesc())
            ->andReturn($rows['sources']);

        Analytics::shouldReceive('get')->once()
            ->withArgs(fn ($period, $metrics, $dimensions, $limit, $orders) => $metrics === ['sessions']
                && $dimensions === ['deviceCategory']
                && $orders[0]->getDesc())
            ->andReturn($rows['devices']);

        Analytics::shouldReceive('get')->once()
            ->withArgs(fn ($period, $metrics, $dimensions, $limit, $orders) => $metrics === ['screenPageViews']
                && $dimensions === ['pagePath']
                && $orders[0]->getDesc())
            ->andReturn($rows['pages']);
    }

    private function configureAnalytics(): void
    {
        config([
            'analytics.property_id' => '123456789',
            'analytics.service_account_credentials_json' => [],
        ]);
    }
}
