<?php

namespace Tests\Unit\Analysis;

use App\Analysis\Support\KeywordMatcher;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class KeywordMatcherTest extends TestCase
{
    public static function cases(): array
    {
        return [
            'начало слова находит словоформы' => [['дорог'], 'Это дороговато для нас', ['дороговато']],
            'середина слова не считается' => [['дорог'], 'Совсем недорого', []],
            'регистр не важен' => [['скидк'], 'СКИДКА будет?', ['скидка']],
            'ё и е равнозначны' => [['ещё'], 'Еще подумаю', ['еще']],
            'пробелы в тексте схлопываются' => [['не сейчас'], 'Давайте не   
сейчас', ['не сейчас']],
            'длинная фраза важнее короткой' => [['не', 'не знаю'], 'Я не знаю', ['не знаю']],
            'несколько совпадений без повторов' => [['дорог'], 'Дорого, очень дорого', ['дорого']],
            'спецсимволы в ключевом слове экранируются' => [['c++'], 'Пишем на c++ и php', ['c++']],
            'цифра перед словом не даёт совпадения' => [['руб'], '100руб', []],
        ];
    }

    #[DataProvider('cases')]
    public function test_matches(array $keywords, string $text, array $expected): void
    {
        $this->assertSame($expected, (new KeywordMatcher($keywords))->matches($text));
    }

    public function test_empty_keyword_list_is_a_configuration_error(): void
    {
        // Пустой список совпал бы со всем или ни с чем — оба варианта молча искажают анализ.
        $this->expectException(\InvalidArgumentException::class);
        new KeywordMatcher(['  ', '']);
    }
}
