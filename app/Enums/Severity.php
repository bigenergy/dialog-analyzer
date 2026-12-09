<?php

namespace App\Enums;

/**
 * Критичность события анализа.
 */
enum Severity: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Низкая',
            self::Medium => 'Средняя',
            self::High => 'Высокая',
        };
    }

    /**
     * Вес для сортировки: чем выше, тем важнее событие.
     */
    public function weight(): int
    {
        return match ($this) {
            self::Low => 1,
            self::Medium => 2,
            self::High => 3,
        };
    }

    /** Колонка dialogs со счётчиком замечаний этой критичности. */
    public function counterColumn(): string
    {
        return "{$this->value}_events_count";
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }
}
