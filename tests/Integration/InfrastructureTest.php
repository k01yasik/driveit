<?php

namespace Tests\Integration;

use App\Friend;
use App\Post;
use App\Repositories\Interfaces\PostRepositoryInterface;
use App\Services\MessageService;
use App\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class InfrastructureTest extends TestCase
{
    use DatabaseMigrations;

    public function test_publication_cache_is_invalidated_after_commit(): void
    {
        $post = Post::factory()->create(['is_published' => false]);
        $repository = app(PostRepositoryInterface::class);
        $this->assertSame([], $repository->getTopPosts(2));
        $version = Cache::get('post-listings-version');

        DB::transaction(function () use ($post, $repository, $version): void {
            $repository->setPublication($post->id, true);
            $this->assertSame($version, Cache::get('post-listings-version'));
        });

        $this->assertNotSame($version, Cache::get('post-listings-version'));
        $this->assertSame([$post->id], array_column($repository->getTopPosts(2), 'id'));
    }

    public function test_redis_worker_delivers_a_queued_message_broadcast_after_commit(): void
    {
        config(['broadcasting.default' => 'log']);
        Log::spy();
        [$sender, $recipient] = User::factory()->count(2)->create()->all();
        $messages = app(MessageService::class);
        Friend::create(['user_id' => $recipient->id, 'friend_id' => $sender->id, 'owner' => false, 'confirmed' => true]);
        $queue = Queue::connection('redis');
        $this->assertSame(0, $queue->size());
        DB::beginTransaction();
        try {
            $text = str_repeat('а', 500);
            $this->assertSame($text, $messages->send($sender, $recipient->id, $text)->refresh()->text);
            $this->assertSame(0, $queue->size());
        } finally {
            DB::rollBack();
        }
        $this->assertSame(0, $queue->size());

        DB::transaction(function () use ($messages, $sender, $recipient, $queue): void {
            $messages->send($sender, $recipient->id, 'Queue test');
            $this->assertSame(0, $queue->size());
        });

        // после коммита в очереди две рассылки: событие сообщения и уведомление о нём
        $this->assertSame(2, $queue->size());
        $this->artisan('queue:work', ['connection' => 'redis', '--once' => true])->assertSuccessful();
        $this->assertSame(1, $queue->size());
        $this->artisan('queue:work', ['connection' => 'redis', '--once' => true])->assertSuccessful();
        $this->assertSame(0, $queue->size());
        Log::shouldHaveReceived('info')->withArgs(
            fn (string $message): bool => str_contains($message, 'MessageSaved')
                && str_contains($message, 'private-user.'.$recipient->id)
                && str_contains($message, 'Queue test')
        )->once();
        // уведомление о новом сообщении уходит в тот же приватный канал Reverb
        Log::shouldHaveReceived('info')->withArgs(
            fn (string $message): bool => str_contains($message, 'BroadcastNotificationCreated')
                && str_contains($message, 'private-user.'.$recipient->id)
        )->once();
    }

    public function test_a_failed_job_is_kept_in_the_failed_jobs_table(): void
    {
        $queue = Queue::connection('redis');
        $queue->push(new FailingJob());
        $this->assertSame(1, $queue->size());

        $this->artisan('queue:work', ['connection' => 'redis', '--once' => true])->run();

        $this->assertSame(0, $queue->size());
        $failed = DB::table('failed_jobs')->sole();
        $this->assertNotEmpty($failed->uuid);
        $this->assertSame('redis', $failed->connection);
        $this->assertStringContainsString('RuntimeException', $failed->exception);
        $this->assertSame(FailingJob::class, json_decode($failed->payload, true)['displayName']);

        // Задача видна artisan-командам и убирается очисткой — иначе провал остаётся незаметным.
        $this->artisan('queue:failed')->assertSuccessful();
        $this->artisan('queue:flush')->assertSuccessful();
        $this->assertSame(0, DB::table('failed_jobs')->count());
    }
}
