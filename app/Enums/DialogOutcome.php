<?php

namespace App\Enums;

/**
 * Результат диалога.
 */
enum DialogOutcome: string
{
    case Purchased = 'purchased';
    case NotPurchased = 'not_purchased';

    public function label(): string
    {
        return match ($this) {
            self::Purchased => 'Купил',
            self::NotPurchased => 'Не купил',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $o) => ['value' => $o->value, 'label' => $o->label()], self::cases());
    }
}
