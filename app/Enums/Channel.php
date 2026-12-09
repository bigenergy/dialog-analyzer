<?php

namespace App\Enums;

/**
 * Канал, через который шёл диалог.
 */
enum Channel: string
{
    case Telegram = 'telegram';
    case WhatsApp = 'whatsapp';
    case Avito = 'avito';
    case Site = 'site';

    public function label(): string
    {
        return match ($this) {
            self::Telegram => 'Telegram',
            self::WhatsApp => 'WhatsApp',
            self::Avito => 'Авито',
            self::Site => 'Чат на сайте',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
