<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Cache\RedisStore;
use Illuminate\Support\Facades\File;

class SessionsService
{
    /** Идентификатор сессии Laravel — 40 буквенно-цифровых символов (Str::random(40)). */
    private const SESSION_ID_PATTERN = '/^[A-Za-z0-9]{40}$/';

    public function __construct(private readonly ?RedisStore $redisStore = null)
    {
    }

    public function directory(): string
    {
        return (string) config('session.files', storage_path('framework/sessions'));
    }

    /**
     * @return list<array{id:string,user_id:int,last_activity:int,is_current:bool}>
     */
    public function all(): array
    {
        $sessions = $this->usesRedisStore() ? $this->redisSessions() : $this->fileSessions();

        usort($sessions, static fn (array $a, array $b): int => $b['last_activity'] <=> $a['last_activity']);

        return $sessions;
    }

    /**
     * @return list<array{id:string,user_id:int,last_activity:int,is_current:bool}>
     */
    public function forUser(int $userId): array
    {
        return array_values(array_filter($this->all(), static fn (array $session): bool => $session['user_id'] === $userId));
    }

    public function destroy(string $sessionId): bool
    {
        if (! preg_match('/^[A-Za-z0-9,_-]{10,128}$/', $sessionId)) {
            return false;
        }

        if ($this->usesRedisStore()) {
            if ($this->redisStore === null) {
                return false;
            }
            try {
                $existed = $this->redisStore->get($sessionId) !== null;
                $this->redisStore->forget($sessionId);

                return $existed;
            } catch (\Throwable) {
                return false;
            }
        }

        $path = $this->directory() . DIRECTORY_SEPARATOR . $sessionId;
        if (! is_file($path)) {
            return false;
        }

        return @unlink($path);
    }

    public function destroyUserSessions(int $userId, ?string $exceptSessionId = null): int
    {
        $count = 0;
        foreach ($this->forUser($userId) as $session) {
            if ($exceptSessionId !== null && hash_equals($exceptSessionId, $session['id'])) {
                continue;
            }
            if ($this->destroy($session['id'])) {
                $count++;
            }
        }

        return $count;
    }

    private function usesRedisStore(): bool
    {
        return (string) config('session.driver') === 'redis';
    }

    private function currentSessionId(): ?string
    {
        try {
            return request()->hasSession() ? request()->session()->getId() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Сессии из redis-кэша: при SESSION_DRIVER=redis Laravel хранит их в кэш-сторе
     * «redis» под ключом «<префикс кэша><id сессии>» (CacheBasedSessionHandler).
     * Префикс общий с обычными ключами кэша, поэтому берём только ключи с id из
     * 40 букв/цифр и проверяем, что в данных есть авторизация (login_*).
     *
     * @return list<array{id:string,user_id:int,last_activity:int,is_current:bool}>
     */
    private function redisSessions(): array
    {
        if ($this->redisStore === null) {
            return [];
        }

        try {
            $prefix = $this->redisStore->getPrefix();
            $connection = $this->redisStore->connection();
            $ids = $this->scanSessionIds($connection, $prefix);

            $currentId = $this->currentSessionId();
            $lifetime = max(1, (int) config('session.lifetime', 120)) * 60;
            $now = time();

            $sessions = [];
            foreach ($ids as $id) {
                $payload = $this->redisStore->get($id);
                $userId = $this->extractUserId(is_string($payload) ? $payload : '');
                if ($userId === null) {
                    continue;
                }

                // TTL продлевается на каждом запросе — по нему восстанавливаем последнюю активность.
                $ttl = (int) $connection->command('ttl', [$prefix . $id]);
                $lastActivity = $ttl > 0 ? $now - max(0, $lifetime - $ttl) : $now;

                $sessions[] = [
                    'id' => $id,
                    'user_id' => $userId,
                    'last_activity' => $lastActivity,
                    'is_current' => $currentId !== null && hash_equals($currentId, $id),
                ];
            }

            return $sessions;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @param  mixed  $connection
     * @return list<string>
     */
    private function scanSessionIds($connection, string $prefix): array
    {
        $ids = [];
        $cursor = '0';

        do {
            $result = $connection->command('scan', [$cursor, 'MATCH', $prefix . '*', 'COUNT', 500]);
            if (! is_array($result) || count($result) < 2) {
                break;
            }

            $cursor = (string) $result[0];
            foreach ((array) $result[1] as $key) {
                $key = (string) $key;
                if (! str_starts_with($key, $prefix)) {
                    continue;
                }
                $id = substr($key, strlen($prefix));
                if (preg_match(self::SESSION_ID_PATTERN, $id) === 1) {
                    $ids[] = $id;
                }
            }
        } while ($cursor !== '0');

        return $ids;
    }

    /**
     * @return list<array{id:string,user_id:int,last_activity:int,is_current:bool}>
     */
    private function fileSessions(): array
    {
        $dir = $this->directory();
        if (! is_dir($dir)) {
            return [];
        }

        $currentId = $this->currentSessionId();
        $sessions = [];

        foreach (File::files($dir) as $file) {
            if ($file->getFilename() === '.gitignore') {
                continue;
            }
            $payload = $this->readPayload($file->getPathname());
            $userId = $this->extractUserId($payload);
            if ($userId === null) {
                continue;
            }
            $id = $file->getFilename();
            $sessions[] = [
                'id' => $id,
                'user_id' => $userId,
                'last_activity' => (int) $file->getMTime(),
                'is_current' => $currentId !== null && hash_equals($currentId, $id),
            ];
        }

        return $sessions;
    }

    private function readPayload(string $path): string
    {
        $raw = @file_get_contents($path);
        if (! is_string($raw) || $raw === '') {
            return '';
        }

        $decoded = @base64_decode($raw, true);
        if (is_string($decoded)) {
            $unserialized = @unserialize($decoded);
            if (is_array($unserialized)) {
                return $decoded;
            }
        }

        return $raw;
    }

    private function extractUserId(string $payload): ?int
    {
        if ($payload === '') {
            return null;
        }
        $data = @unserialize($payload);
        if (! is_array($data)) {
            return null;
        }
        foreach ($data as $key => $value) {
            if (is_string($key) && str_starts_with($key, 'login_') && is_numeric($value)) {
                return (int) $value;
            }
        }

        return null;
    }
}
