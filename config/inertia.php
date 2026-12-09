<?php

return [
    'ssr' => [
        'enabled' => false,
        'url' => 'http://127.0.0.1:13714',
    ],

    // Страницы лежат в resources/js/pages (в нижнем регистре, как в стартовом наборе Laravel).
    'ensure_pages_exist' => false,
    'page_paths' => [resource_path('js/pages')],
    'page_extensions' => ['vue'],

    'testing' => [
        // В тестах assertInertia()->component() проверяет, что файл страницы существует.
        'ensure_pages_exist' => true,
        'page_paths' => [resource_path('js/pages')],
        'page_extensions' => ['vue'],
    ],

    'history' => [
        'encrypt' => false,
    ],
];
