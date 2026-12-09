<?php

namespace App\Analysis\Exceptions;

use RuntimeException;

/**
 * Правило ссылается на детектор, которого нет в реестре (например, класс удалили из конфига).
 */
final class UnknownDetectorException extends RuntimeException
{
    public static function forKey(string $key): self
    {
        return new self("Детектор «{$key}» не зарегистрирован.");
    }
}
