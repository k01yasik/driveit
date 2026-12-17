<?php

declare(strict_types=1);

namespace App\Services;

use TeamTNT\TNTSearch\Stemmer\RussianStemmer;

/**
 * Подсветка совпадений на странице результатов поиска.
 *
 * Текст экранируется здесь же (шаблон выводит результат через {!! !!}),
 * слова сравниваются по основам тем же стеммером, что и в поисковом индексе:
 * запрос «зима» подсветит «зиме».
 */
class SearchHighlighter
{
    private const MIN_TOKEN_LENGTH = 2;

    private RussianStemmer $stemmer;

    public function __construct()
    {
        $this->stemmer = new RussianStemmer();
    }

    public function highlight(?string $text, ?string $query): string
    {
        $text = (string) $text;
        $query = trim((string) $query);

        if ($text === '' || $query === '') {
            return e($text);
        }

        $stems = $this->queryStems($query);

        if ($stems === []) {
            return e($text);
        }

        // Нечётные элементы — слова, чётные — разделители между ними:
        // экранируем каждый кусок отдельно, чтобы не разорвать HTML-сущности.
        $parts = preg_split('/([\p{L}\p{N}]+)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$text];
        $result = '';

        foreach ($parts as $index => $part) {
            if ($index % 2 === 0 || !$this->matches($part, $stems)) {
                $result .= e($part);
                continue;
            }

            $result .= '<mark>' . e($part) . '</mark>';
        }

        return $result;
    }

    /**
     * @return list<string>
     */
    private function queryStems(string $query): array
    {
        preg_match_all('/[\p{L}\p{N}]+/u', mb_strtolower($query), $matches);

        $stems = [];

        foreach ($matches[0] as $token) {
            if (mb_strlen($token) >= self::MIN_TOKEN_LENGTH) {
                $stems[] = $this->stemmer->stem($token);
            }
        }

        return array_values(array_unique(array_filter($stems)));
    }

    /**
     * @param list<string> $stems
     */
    private function matches(string $word, array $stems): bool
    {
        $stem = $this->stemmer->stem(mb_strtolower($word));

        foreach ($stems as $needle) {
            if ($needle !== '' && str_starts_with($stem, $needle)) {
                return true;
            }
        }

        return false;
    }
}
