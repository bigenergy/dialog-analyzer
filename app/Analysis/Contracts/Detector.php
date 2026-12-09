<?php

namespace App\Analysis\Contracts;

use App\Analysis\Finding;
use App\Analysis\ParamDefinition;
use App\Analysis\Transcript;

/**
 * Детектор — тип проверки переписки. Сам по себе ничего не запускает:
 * его включают правила (analysis_rules), задавая параметры и критичность.
 *
 * Чтобы добавить новый тип проверки: реализуйте интерфейс и добавьте класс в config/analysis.php.
 */
interface Detector
{
    /**
     * Ключ, по которому правило ссылается на детектор (analysis_rules.detector). Не меняется после выпуска.
     */
    public function key(): string;

    public function name(): string;

    public function description(): string;

    /**
     * @return list<ParamDefinition>
     */
    public function parameters(): array;

    /**
     * Найти ситуации в переписке. Должен быть чистой функцией: без обращений к базе и побочных эффектов.
     *
     * @param  array<string, mixed>  $params  параметры правила, уже приведённые к типам из parameters()
     * @return iterable<Finding>
     */
    public function detect(Transcript $transcript, array $params): iterable;
}
