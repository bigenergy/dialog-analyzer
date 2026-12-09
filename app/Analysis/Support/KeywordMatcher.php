<?php

namespace App\Analysis\Support;

/**
 * Поиск слов и фраз в тексте сообщения.
 *
 * - регистр и «ё/е» не различаются;
 * - ключ ищется с начала слова: «дорог» находит «дорого», «дороговато», но не «недорого»;
 * - пробел в фразе совпадает с любым количеством пробельных символов;
 * - возвращаются найденные слова целиком, чтобы в событии было видно, что именно написал человек.
 */
final class KeywordMatcher
{
    private readonly string $pattern;

    /**
     * @param  list<string>  $keywords
     */
    public function __construct(array $keywords)
    {
        $keywords = array_values(array_filter(array_map(self::normalize(...), $keywords)));

        if ($keywords === []) {
            throw new \InvalidArgumentException('Нужен хотя бы один ключ.');
        }

        // Длинные фразы раньше коротких, чтобы «в другом месте» не перехватывалось более коротким ключом.
        usort($keywords, fn (string $a, string $b) => mb_strlen($b) <=> mb_strlen($a));

        $alternatives = array_map(
            fn (string $k) => preg_replace('/\\\\? +/u', '\s+', preg_quote($k, '/')),
            $keywords,
        );

        $this->pattern = '/(?<![\p{L}\p{N}])(?:'.implode('|', $alternatives).')[\p{L}\p{N}]*/u';
    }

    public static function normalize(string $text): string
    {
        $text = mb_strtolower(trim($text));
        $text = str_replace('ё', 'е', $text);

        return (string) preg_replace('/\s+/u', ' ', $text);
    }

    /**
     * @return list<string> найденные слова (в нормализованном виде), без повторов
     */
    public function matches(string $text): array
    {
        preg_match_all($this->pattern, self::normalize($text), $found);

        return array_values(array_unique($found[0]));
    }
}
