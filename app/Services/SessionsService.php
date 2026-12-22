<?php

declare(strict_types=1);

namespace App\Services;

use App\User;
use Illuminate\Support\Facades\File;

class SessionsService
{
    public function directory(): string
    {
        return (string) config('session.files', storage_path('framework/sessions'));
    }

    /**
     * @return list<array{id:string,user_id:int,last_activity:int,is_current:bool}>
     */
    public function all(): array
    {
        $dir = $this->directory();
        if (! is_dir($dir)) {
            return [];
        }

        $currentId = null;
        try {
            $currentId = request()->hasSession() ? request()->session()->getId() : null;
        } catch (\Throwable) {
            $currentId = null;
        }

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
