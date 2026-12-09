<?php

namespace App\Analysis\Support;

final class Quote
{
    /**
     * «дорого», «скидку» — для текстов событий.
     *
     * @param  list<string>  $items
     */
    public static function list(array $items, int $limit = 5): string
    {
        $shown = array_map(fn (string $i) => "«{$i}»", array_slice($items, 0, $limit));
        $more = count($items) - count($shown);

        return implode(', ', $shown).($more > 0 ? " и ещё {$more}" : '');
    }
}
