<?php

namespace Tests\Feature\Admin;

use App\Services\SessionsService;
use App\User;
use Illuminate\Cache\RedisStore;
use Illuminate\Contracts\Redis\Factory as RedisFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * На проде SESSION_DRIVER=redis: сессии лежат в redis-кэше (store redis) под префиксом
 * кэша, а SessionsService читал файлы storage/framework/sessions и всегда отдавал
 * «Активных сеансов нет». Здесь redis-стор подменён поддельным соединением.
 */
class AdminSessionsRedisTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();

        $this->admin = User::factory()->create([
            'username' => 'm.orlov',
            'email' => 'orlov@example.com',
            'email_verified_at' => now(),
        ]);
        DB::table('profiles')->insert([
            'user_id' => $this->admin->id,
            'avatar' => '/avatar.png',
            'public' => true,
            'first_name' => 'Михаил',
            'last_name' => 'Орлов',
        ]);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));

        config(['session.driver' => 'redis']);
    }

    /**
     * Поддельный redis-стор с настоящим RedisStore: prefix, сериализация и команды
     * (scan/ttl/del) идут тем же путём, что и на проде.
     *
     * @return array{0: RedisStore, 1: object}
     */
    private function fakeRedisStore(): array
    {
        $connection = new class {
            /** @var array<string, array{value: string, ttl: int}> */
            public array $data = [];

            public function get($key)
            {
                return $this->data[$key]['value'] ?? null;
            }

            public function setex($key, $ttl, $value): bool
            {
                $this->data[$key] = ['value' => $value, 'ttl' => (int) $ttl];

                return true;
            }

            public function del($key): int
            {
                if (! isset($this->data[$key])) {
                    return 0;
                }
                unset($this->data[$key]);

                return 1;
            }

            public function command($method, array $parameters = [])
            {
                if ($method === 'scan') {
                    $pattern = (string) ($parameters[2] ?? '*');
                    $regex = '/^' . str_replace('\*', '.*', preg_quote($pattern, '/')) . '$/';
                    $keys = array_values(array_filter(
                        array_keys($this->data),
                        static fn (string $key): bool => (bool) preg_match($regex, $key)
                    ));

                    return ['0', $keys];
                }

                if ($method === 'ttl') {
                    return $this->data[$parameters[0]]['ttl'] ?? -2;
                }

                return null;
            }
        };

        $factory = new class($connection) implements RedisFactory {
            public function __construct(private readonly object $connection)
            {
            }

            public function connection($name = null)
            {
                return $this->connection;
            }
        };

        $store = new RedisStore($factory, 'driveit_cache', 'default');
        $this->app->instance(RedisStore::class, $store);

        return [$store, $connection];
    }

    public function test_active_sessions_are_read_from_redis_cache_store(): void
    {
        [$store] = $this->fakeRedisStore();

        $target = User::factory()->create(['username' => 'sess.user', 'email' => 'sess@example.com']);
        $sid = str_repeat('a', 40);
        $store->put($sid, serialize(['login_web_abc' => $target->id]), 1800);
        // обычный ключ кэша с похожим содержимым в список сеансов попасть не должен
        $store->put('seo:page.home', serialize(['login_web_abc' => $target->id]), 1800);
        // ключ с id-формой, но без авторизации (гостевая сессия) — тоже мимо
        $store->put(str_repeat('f', 40), serialize(['_token' => 'guest']), 1800);

        $sessions = app(SessionsService::class)->all();

        $this->assertCount(1, $sessions);
        $this->assertSame($sid, $sessions[0]['id']);
        $this->assertSame($target->id, $sessions[0]['user_id']);
        $this->assertGreaterThan(time() - 300, $sessions[0]['last_activity']);
    }

    public function test_destroy_removes_only_the_target_session(): void
    {
        [$store, $connection] = $this->fakeRedisStore();

        $target = User::factory()->create(['username' => 'sess.user', 'email' => 'sess@example.com']);
        $sid = str_repeat('a', 40);
        $store->put($sid, serialize(['login_web_abc' => $target->id]), 1800);
        $store->put('seo:page.home', serialize(['login_web_abc' => $target->id]), 1800);

        $this->assertTrue(app(SessionsService::class)->destroy($sid));

        $this->assertArrayNotHasKey('driveit_cache' . $sid, $connection->data);
        $this->assertArrayHasKey('driveit_cacheseo:page.home', $connection->data);
        $this->assertSame([], app(SessionsService::class)->all());
    }

    public function test_destroy_user_sessions_removes_all_user_sessions_and_keeps_others(): void
    {
        [$store, $connection] = $this->fakeRedisStore();

        $target = User::factory()->create(['username' => 'sess.user', 'email' => 'sess@example.com']);
        $other = User::factory()->create(['username' => 'other.user', 'email' => 'other@example.com']);

        $first = str_repeat('b', 40);
        $second = str_repeat('c', 40);
        $foreign = str_repeat('d', 40);
        $store->put($first, serialize(['login_web_abc' => $target->id]), 1800);
        $store->put($second, serialize(['login_web_abc' => $target->id]), 1800);
        $store->put($foreign, serialize(['login_web_abc' => $other->id]), 1800);

        $this->assertSame(2, app(SessionsService::class)->destroyUserSessions($target->id));

        $this->assertArrayNotHasKey('driveit_cache' . $first, $connection->data);
        $this->assertArrayNotHasKey('driveit_cache' . $second, $connection->data);
        $this->assertArrayHasKey('driveit_cache' . $foreign, $connection->data);
    }

    public function test_sessions_page_and_user_card_render_redis_sessions(): void
    {
        // страницу проверяем на файловом драйвере (в phpunit SESSION_DRIVER=array),
        // а сам сервис — с подменённым redis-стором выше; здесь убеждаемся, что
        // контроллер и вьюхи не завязаны на конкретный стор
        $dir = sys_get_temp_dir() . '/driveit-sessions-' . uniqid();
        mkdir($dir, 0777, true);
        config(['session.driver' => 'file', 'session.files' => $dir]);

        $target = User::factory()->create(['username' => 'sess.user', 'email' => 'sess@example.com']);
        $sid = 'session-file-abc123456';
        file_put_contents($dir . '/' . $sid, serialize(['login_web_abc' => $target->id]));

        $this->actingAs($this->admin)->get(route('admin.sessions'))
            ->assertOk()
            ->assertSee('sess.user');

        $this->actingAs($this->admin)->get(route('admin.user.edit', ['username' => $target->username]))
            ->assertOk()
            ->assertSee(substr($sid, 0, 16));

        @unlink($dir . '/' . $sid);
        @rmdir($dir);
    }

    public function test_redis_sessions_are_empty_when_store_is_not_available(): void
    {
        $this->app->instance(RedisStore::class, new RedisStore(
            new class implements RedisFactory {
                public function connection($name = null)
                {
                    throw new \RuntimeException('redis is down');
                }
            },
            'driveit_cache',
            'default'
        ));

        $this->assertSame([], app(SessionsService::class)->all());
        $this->assertFalse(app(SessionsService::class)->destroy(str_repeat('a', 40)));
    }
}
