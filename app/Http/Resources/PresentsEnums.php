<?php

namespace App\Http\Resources;

use BackedEnum;

/**
 * Перечисления уходят во фронтенд парой «значение + подпись», чтобы подписи жили в одном месте.
 */
trait PresentsEnums
{
    /**
     * @return array{value: string|int, label: string}|null
     */
    protected function enum(?BackedEnum $enum): ?array
    {
        if ($enum === null) {
            return null;
        }

        return [
            'value' => $enum->value,
            'label' => method_exists($enum, 'label') ? $enum->label() : (string) $enum->value,
        ];
    }
}
