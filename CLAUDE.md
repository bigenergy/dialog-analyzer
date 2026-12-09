# CLAUDE.md

Сервис анализа диалогов отдела продаж: Laravel 12 + Inertia/Vue 3 (TypeScript) + PostgreSQL 17, всё в Docker Compose.

## Команды

- Запуск: `docker compose up -d --build` → http://localhost:8080 (admin@example.com / password).
- Тесты: `docker compose exec app php artisan test` (база `dialogs_test`, создаётся init-скриптом PostgreSQL).
- Стиль PHP: `docker compose exec app vendor/bin/pint`.
- Фронтенд: `npm ci`, затем `npx vue-tsc --noEmit`, `npx eslint resources/js`, `npx prettier --write resources/js`.
- Переанализ: `docker compose exec app php artisan dialogs:analyze [id…] [--queue]`.

Ассеты собираются при сборке образа. Для разработки без пересборки можно создать `docker-compose.override.yml`
(в .gitignore) и смонтировать в контейнеры `app/`, `config/`, `database/`, `routes/`, `tests/`.

## Устройство

- `app/Analysis/` — движок. `Detector` (код, один тип проверки) + `AnalysisRule` (строка в БД: детектор, `params` jsonb, критичность).
  Детекторы получают `Transcript` (без БД) и возвращают `Finding` с сообщениями-основаниями.
- Параметры детектора описываются `ParamDefinition`: из них же строятся валидация (`AnalysisRuleRequest`) и поля формы (`ParamField.vue`).
- Новый детектор: класс в `app/Analysis/Detectors` + строка в `config/analysis.php`. Форму и валидацию не трогать.
- `DialogAnalyzer` идемпотентен: транзакция, `lockForUpdate`, удаление и запись событий. Ошибка одного правила не прерывает остальные.
- Изменение правила ставит `ReanalyzeAllDialogs` в очередь (контейнер `queue`).

## Договорённости

- Порядок сообщений — `messages.position`, не `sent_at`.
- Демо-диалоги в `database/seeders/data/dialogs.php` содержат `expect`: при изменении правил или сценариев обновлять его, `SeededDialogsTest` сверяет.
- Тексты интерфейса и сообщения валидации на русском (`lang/ru`).
- Права: менять правила может только `admin` (`AnalysisRulePolicy`, проверка на маршрутах).
- Тесты не запускаются на базе без суффикса `_test` (`tests/TestCase.php`).
