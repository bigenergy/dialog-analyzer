<?php

namespace App\Analysis;

/**
 * Итог анализа одного диалога.
 */
final readonly class AnalysisReport
{
    /**
     * @param  array<string, string>  $failedRules  код правила => причина
     */
    public function __construct(
        public int $dialogId,
        public int $eventsCount,
        public array $failedRules = [],
    ) {}

    public function hasFailures(): bool
    {
        return $this->failedRules !== [];
    }
}
