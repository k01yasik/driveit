<?php

declare(strict_types=1);

namespace App\Services;

use App\Post;
use PDO;
use TeamTNT\TNTSearch\Stemmer\RussianStemmer;
use Throwable;

/**
 * Поиск «на лету»: TNTSearch ищет по точным основам слов, поэтому недописанное
 * последнее слово («прогу») не находит «прогулка». Расширяем последнее слово:
 * берём его основу, находим в wordlist индекса все термины с этим префиксом
 * и подставляем их в запрос — дальше TNTSearch считает релевантность как обычно.
 *
 * Если префиксных совпадений нет (например, опечатка) или индекса ещё нет,
 * запрос возвращается без изменений — такие случаи обрабатывает фаззи-поиск.
 */
class SearchQueryExpander
{
    private const MAX_TERMS = 20;

    private RussianStemmer $stemmer;

    public function __construct()
    {
        $this->stemmer = new RussianStemmer();
    }

    public function expand(string $query): string
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', trim($query), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($words === []) {
            return trim($query);
        }

        $last = array_pop($words);
        $terms = $this->prefixTerms($this->stemmer->stem(mb_strtolower($last)));

        if ($terms === []) {
            $words[] = $last;

            return implode(' ', $words);
        }

        return implode(' ', array_merge($words, $terms));
    }

    /**
     * Все термины индекса, начинающиеся с основы последнего слова.
     *
     * @return list<string>
     */
    private function prefixTerms(string $stem): array
    {
        if ($stem === '' || ! preg_match('/^[\p{L}\p{N}]+$/u', $stem)) {
            return [];
        }

        $path = $this->indexPath();

        if ($path === null) {
            return [];
        }

        try {
            $pdo = new PDO('sqlite:' . $path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $statement = $pdo->prepare(
                'SELECT term FROM wordlist WHERE term LIKE :prefix ORDER BY num_docs DESC, length(term) ASC LIMIT ' . self::MAX_TERMS
            );
            $statement->execute(['prefix' => $stem . '%']);

            return array_map('strval', $statement->fetchAll(PDO::FETCH_COLUMN));
        } catch (Throwable) {
            // индекс занят/повреждён/не создан — не роняем поиск, отдаём запрос как есть
            return [];
        }
    }

    private function indexPath(): ?string
    {
        $storage = rtrim((string) config('scout.tntsearch.storage', storage_path()), '/');
        $path = $storage . '/' . (new Post())->searchableAs() . '.index';

        return is_file($path) ? $path : null;
    }
}
