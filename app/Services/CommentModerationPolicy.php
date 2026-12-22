<?php

declare(strict_types=1);

namespace App\Services;

use App\Comment;

/**
 * Проверка комментария перед публикацией: стоп-слова и ссылки.
 * Пока правила берутся из config('moderation'), на этапе настроек
 * значения переедут в админку.
 */
class CommentModerationPolicy
{
    /**
     * @return array{status:string,reason:?string}
     */
    public function inspect(string $message): array
    {
        $text = mb_strtolower(trim(html_entity_decode(strip_tags($message), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        $stopWords = (array) config('moderation.stop_words', ['казино', 'ставки на спорт', 'займ онлайн', 'купить диплом', 'порно']);
        foreach ($stopWords as $word) {
            $word = mb_strtolower(trim((string) $word));
            if ($word !== '' && mb_strpos($text, $word) !== false) {
                return [
                    'status' => Comment::STATUS_SPAM,
                    'reason' => 'Сработало стоп-слово: ' . $word,
                ];
            }
        }

        if ((bool) config('moderation.flag_links', true) && preg_match('~https?://|www\.~iu', $text) === 1) {
            return [
                'status' => Comment::STATUS_PENDING,
                'reason' => 'Комментарий содержит ссылку — нужна проверка модератором.',
            ];
        }

        return ['status' => Comment::STATUS_PENDING, 'reason' => null];
    }
}
