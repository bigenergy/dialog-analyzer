<?php

namespace App\Enums;

/**
 * Роль пользователя системы.
 *
 * admin — руководитель отдела продаж: видит всё и управляет правилами анализа.
 * analyst — аналитик или менеджер по качеству: смотрит диалоги и правила, но не меняет их.
 */
enum UserRole: string
{
    case Admin = 'admin';
    case Analyst = 'analyst';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Администратор',
            self::Analyst => 'Аналитик',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
