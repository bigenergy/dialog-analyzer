<?php

namespace App\Analysis;

/**
 * Результат срабатывания детектора: что произошло и на какие сообщения это опирается.
 * Критичность и привязку к правилу добавляет анализатор: детектор о них не знает.
 */
final readonly class Finding
{
    /**
     * @param  list<TranscriptMessage>  $messages  сообщения-основания вывода
     * @param  array<string, mixed>  $context  числа и совпадения для отображения и отладки
     */
    public function __construct(
        public string $summary,
        public array $messages = [],
        public array $context = [],
    ) {}
}
