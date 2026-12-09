<?php

namespace App\Analysis\Support;

final class Duration
{
    /**
     * 47 → «47 мин», 185 → «3 ч 5 мин», 1500 → «1 д 1 ч».
     */
    public static function humanize(int $minutes): string
    {
        if ($minutes < 60) {
            return "{$minutes} мин";
        }

        $days = intdiv($minutes, 1440);
        $hours = intdiv($minutes % 1440, 60);
        $rest = $minutes % 60;

        if ($days > 0) {
            return $hours > 0 ? "{$days} д {$hours} ч" : "{$days} д";
        }

        return $rest > 0 ? "{$hours} ч {$rest} мин" : "{$hours} ч";
    }
}
