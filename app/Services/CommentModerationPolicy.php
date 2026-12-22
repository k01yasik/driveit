<?php

declare(strict_types=1);

namespace App\Services;

use App\Comment;

/**
 * Проверка комментария перед публикацией: стоп-слова, ссылки и правило
 * «какие комментарии проверять» из настроек модерации.
 */
class CommentModerationPolicy
{
    public function __construct(private readonly SettingsService $settings)
    {
    }

    /**
     * @return array{status:string,reason:?string}
     */
    public function inspect(string $message, int $userCommentsBefore = 0): array
    {
        $text = mb_strtolower(trim(html_entity_decode(strip_tags($message), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        $stopWords = (array) $this->settings->get('moderation.stop_words', []);
        foreach ($stopWords as $word) {
            $word = mb_strtolower(trim((string) $word));
            if ($word !== '' && mb_strpos($text, $word) !== false) {
                return [
                    'status' => Comment::STATUS_SPAM,
                    'reason' => 'Сработало стоп-слово: ' . $word,
                ];
            }
        }

        $hasLink = preg_match('~https?://|www\.~iu', $text) === 1;
        if ($hasLink && (bool) $this->settings->get('moderation.check_links', true)) {
            return [
                'status' => Comment::STATUS_PENDING,
                'reason' => 'Комментарий содержит ссылку — нужна проверка модератором.',
            ];
        }

        $rule = (string) $this->settings->get('moderation.comment_rule', 'first3');
        $needsReview = match ($rule) {
            'all' => true,
            'links' => $hasLink,
            default => $userCommentsBefore < 3,
        };

        return [
            'status' => $needsReview ? Comment::STATUS_PENDING : Comment::STATUS_PUBLISHED,
            'reason' => null,
        ];
    }
}
