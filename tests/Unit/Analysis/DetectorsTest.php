<?php

namespace Tests\Unit\Analysis;

use App\Analysis\Detectors\ClientSilenceDetector;
use App\Analysis\Detectors\KeywordDetector;
use App\Analysis\Detectors\MissingPhraseDetector;
use App\Analysis\Detectors\ResponseTimeDetector;
use App\Analysis\Detectors\UnansweredClientDetector;
use App\Analysis\Transcript;
use PHPUnit\Framework\TestCase;
use Tests\Support\BuildsTranscripts;

/**
 * Детекторы работают с чистой перепиской (Transcript), поэтому проверяются без базы и фреймворка.
 */
class DetectorsTest extends TestCase
{
    use BuildsTranscripts;

    public function test_response_time_counts_from_first_unanswered_client_message(): void
    {
        $transcript = $this->transcript([
            ['c', 0, 'Здравствуйте, сколько стоит?'],
            ['c', 20, 'Алло?'],
            ['m', 50, 'Добрый день! 5000 ₽.'],
            ['c', 55, 'А сроки?'],
            ['m', 60, 'Неделя.'],
        ]);

        $findings = $this->detect(new ResponseTimeDetector, $transcript, ['threshold_minutes' => 30]);

        $this->assertCount(1, $findings);
        $this->assertSame([1, 3], $this->positions($findings[0]));
        $this->assertSame(50, $findings[0]->context['minutes']);
        $this->assertSame('Менеджер ответил через 50 мин на сообщение клиента №1', $findings[0]->summary);
    }

    public function test_response_time_ignores_answers_within_threshold_and_manager_initiated_messages(): void
    {
        $transcript = $this->transcript([
            ['m', 0, 'Здравствуйте! Напоминаю про продление.'],
            ['m', 500, 'Актуально?'],
            ['c', 600, 'Да'],
            ['m', 630, 'Отлично'],
        ]);

        $this->assertSame([], $this->detect(new ResponseTimeDetector, $transcript, ['threshold_minutes' => 30]));
    }

    public function test_response_time_threshold_is_exclusive(): void
    {
        $transcript = $this->transcript([['c', 0, 'Вопрос'], ['m', 30, 'Ответ']]);

        $this->assertSame([], $this->detect(new ResponseTimeDetector, $transcript, ['threshold_minutes' => 30]));
        $this->assertCount(1, $this->detect(new ResponseTimeDetector, $transcript, ['threshold_minutes' => 29]));
    }

    public function test_unanswered_client_reports_all_trailing_client_messages(): void
    {
        $transcript = $this->transcript([
            ['c', 0, 'Здравствуйте'],
            ['m', 5, 'Добрый день'],
            ['c', 10, 'Есть вопрос'],
            ['c', 40, 'Ответьте, пожалуйста'],
        ]);

        $findings = $this->detect(new UnansweredClientDetector, $transcript);

        $this->assertCount(1, $findings);
        $this->assertSame([3, 4], $this->positions($findings[0]));
        $this->assertSame('2 сообщения клиента подряд (№3–№4) остались без ответа', $findings[0]->summary);
    }

    public function test_unanswered_client_is_silent_when_manager_has_last_word(): void
    {
        $transcript = $this->transcript([['c', 0, 'Вопрос'], ['m', 5, 'Ответ']]);

        $this->assertSame([], $this->detect(new UnansweredClientDetector, $transcript));
    }

    public function test_client_silence_requires_question_by_default(): void
    {
        $question = $this->transcript([['c', 0, 'Интересно'], ['m', 5, 'Созвонимся завтра?']]);
        $statement = $this->transcript([['c', 0, 'Интересно'], ['m', 5, 'Отправил презентацию.']]);

        $this->assertCount(1, $this->detect(new ClientSilenceDetector, $question));
        $this->assertSame([], $this->detect(new ClientSilenceDetector, $statement));
        $this->assertCount(1, $this->detect(new ClientSilenceDetector, $statement, ['require_question' => false]));
    }

    public function test_question_mark_inside_a_link_is_not_a_question(): void
    {
        $link = $this->transcript([['c', 0, 'Интересно'], ['m', 5, 'Оплата здесь: https://pay.example.com/order?id=5']]);
        $question = $this->transcript([['c', 0, 'Интересно'], ['m', 5, 'Удобно созвониться?!']]);
        $middle = $this->transcript([['c', 0, 'Интересно'], ['m', 5, 'Когда удобно созвониться? Пришлю приглашение.']]);

        $this->assertSame([], $this->detect(new ClientSilenceDetector, $link));
        $this->assertCount(1, $this->detect(new ClientSilenceDetector, $question));
        $this->assertCount(1, $this->detect(new ClientSilenceDetector, $middle));
    }

    public function test_client_silence_needs_client_to_have_written_before(): void
    {
        $coldMessage = $this->transcript([['m', 0, 'Здравствуйте! Интересно наше предложение?']]);

        $this->assertSame([], $this->detect(new ClientSilenceDetector, $coldMessage));
    }

    public function test_keyword_detector_filters_by_sender_and_quotes_matches(): void
    {
        $transcript = $this->transcript([
            ['c', 0, 'Дороговато, а скидка будет?'],
            ['m', 5, 'Скидку дадим при оплате за год'],
        ]);
        $keywords = ['дорог', 'скидк'];

        $client = $this->detect(new KeywordDetector, $transcript, ['sender' => 'client', 'keywords' => $keywords]);
        $any = $this->detect(new KeywordDetector, $transcript, ['sender' => 'any', 'keywords' => $keywords]);

        $this->assertCount(1, $client);
        $this->assertSame('В сообщении клиента №1: «дороговато», «скидка»', $client[0]->summary);
        $this->assertSame(['дороговато', 'скидка'], $client[0]->context['matches']);
        $this->assertCount(2, $any);
    }

    public function test_missing_phrase_in_first_manager_message(): void
    {
        $withGreeting = $this->transcript([['c', 0, 'Нужен счёт'], ['m', 5, 'Добрый день! Высылаю'], ['m', 6, 'Готово']]);
        $withoutGreeting = $this->transcript([['c', 0, 'Нужен счёт'], ['m', 5, 'Высылаю'], ['m', 6, 'Добрый день, всё готово']]);
        $params = ['scope' => 'first_message', 'keywords' => ['добрый', 'здравствуй']];

        $this->assertSame([], $this->detect(new MissingPhraseDetector, $withGreeting, $params));

        $findings = $this->detect(new MissingPhraseDetector, $withoutGreeting, $params);
        $this->assertCount(1, $findings);
        $this->assertSame([2], $this->positions($findings[0]));
    }

    public function test_missing_phrase_in_whole_dialog_points_to_all_manager_messages(): void
    {
        $transcript = $this->transcript([['c', 0, 'Подумаю'], ['m', 5, 'Хорошо'], ['c', 6, 'Пока'], ['m', 7, 'До свидания']]);

        $findings = $this->detect(new MissingPhraseDetector, $transcript, ['scope' => 'whole_dialog', 'keywords' => ['созвон', 'встреч']]);

        $this->assertCount(1, $findings);
        $this->assertSame([2, 4], $this->positions($findings[0]));
    }

    public function test_missing_phrase_skips_dialogs_where_manager_never_wrote(): void
    {
        $transcript = $this->transcript([['c', 0, 'Здравствуйте']]);

        $this->assertSame([], $this->detect(new MissingPhraseDetector, $transcript, ['scope' => 'whole_dialog', 'keywords' => ['созвон']]));
    }

    public function test_messages_are_processed_in_position_order_even_if_given_unsorted(): void
    {
        $transcript = $this->transcript([['c', 0, 'Вопрос'], ['m', 90, 'Ответ']]);
        $reversed = new Transcript($transcript->outcome, array_reverse($transcript->messages()));

        $this->assertCount(1, $this->detect(new ResponseTimeDetector, $reversed, ['threshold_minutes' => 30]));
    }
}
