<?php

namespace App\Enums;

/**
 * Автор сообщения в диалоге.
 */
enum MessageSender: string
{
    case Client = 'client';
    case Manager = 'manager';

    public function label(): string
    {
        return match ($this) {
            self::Client => 'Клиент',
            self::Manager => 'Менеджер',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
