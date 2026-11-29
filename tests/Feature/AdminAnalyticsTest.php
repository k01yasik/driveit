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

    public function test_dashboard_renders_the_ga4_charts_and_uses_active_users_for_geography(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 29));
        $this->configureAnalytics();

        Analytics::shouldReceive('get')->once()
            ->withArgs(function ($period, $metrics, $dimensions, $limit, $orders) {
                return $period->startDate->format('Y-m-d') === '2026-11-01'
                    && $period->endDate->format('Y-m-d') === '2026-11-29'
                    && $metrics === ['activeUsers', 'sessions', 'eventCount']
                    && $dimensions === ['date']
                    && $limit === 31 && !$orders[0]->getDesc();
            })->andReturn(collect([['date' => now(), 'activeUsers' => '5', 'sessions' => '7', 'eventCount' => '12']]));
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
                'datesQuery' => [now()->toFormattedDateString()], 'usersQuery' => [5], 'sessionQuery' => [7], 'hitsQuery' => [12],
                'countryQueryLabels' => ['Test country'], 'countryQueryData' => [4],
                'cityQueryLabels' => ['Test city'], 'cityQueryData' => [3],
            ])
            ->assertSee('window.dashboardData', false)
            ->assertSee('Test country')
            ->assertSee('id="usersChart"', false)
            ->assertSee('id="countryChart"', false)
            ->assertSee('id="cityChart"', false);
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
            ->assertSee('id="postChart"', false)
            ->assertSee('id="countryChart"', false)
            ->assertDontSee('id="usersChart"', false)
            ->assertSee(__('Google Analytics data is unavailable'))
            ->assertSee(__('No analytics data for this period'));
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_dashboard_works_without_a_configured_property_or_credentials_file(): void
    {
        Analytics::shouldReceive('get')->never();
        config(['analytics.property_id' => null]);
        $this->get(route('admin.index'))->assertOk()->assertViewHas('analytics', []);

        config([
            'analytics.property_id' => '123456789',
            'analytics.service_account_credentials_json' => storage_path('missing-analytics-credentials.json'),
        ]);
        $this->get(route('admin.index'))->assertOk()->assertViewHas('analytics', [])
            ->assertSee(__('Google Analytics data is unavailable'));
    }

    private function configureAnalytics(): void
    {
        config([
            'analytics.property_id' => '123456789',
            'analytics.service_account_credentials_json' => [],
        ]);
    }
}
