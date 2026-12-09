<?php

use App\Analysis\Detectors\ClientSilenceDetector;
use App\Analysis\Detectors\KeywordDetector;
use App\Analysis\Detectors\MissingPhraseDetector;
use App\Analysis\Detectors\ResponseTimeDetector;
use App\Analysis\Detectors\UnansweredClientDetector;

return [
    /*
    | Детекторы — типы проверок, на которых строятся правила анализа.
    | Новый тип проверки: класс, реализующий App\Analysis\Contracts\Detector, плюс строка здесь.
    | Новое правило на существующем детекторе добавляется в интерфейсе, без изменения кода.
    */
    'detectors' => [
        ResponseTimeDetector::class,
        UnansweredClientDetector::class,
        ClientSilenceDetector::class,
        KeywordDetector::class,
        MissingPhraseDetector::class,
    ],

    // Очередь для фонового переанализа после изменения правил.
    'queue' => env('ANALYSIS_QUEUE', 'default'),
];
