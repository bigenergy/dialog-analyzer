<?php

namespace App\Http\Requests;

use App\Enums\DialogOutcome;
use App\Enums\Severity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Фильтры списка диалогов.
 */
class DialogIndexRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'outcome' => ['nullable', Rule::enum(DialogOutcome::class)],
            'manager_id' => ['nullable', 'integer', 'exists:managers,id'],
            'severity' => ['nullable', Rule::enum(Severity::class)],
            'rule_id' => ['nullable', 'integer', 'exists:analysis_rules,id'],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'outcome' => 'результат',
            'manager_id' => 'менеджер',
            'severity' => 'критичность',
            'rule_id' => 'правило',
            'search' => 'поиск',
        ];
    }

    /**
     * @return array{outcome: ?string, manager_id: ?int, severity: ?string, rule_id: ?int, search: ?string}
     */
    public function filters(): array
    {
        $data = $this->validated();

        return [
            'outcome' => $data['outcome'] ?? null,
            'manager_id' => isset($data['manager_id']) ? (int) $data['manager_id'] : null,
            'severity' => $data['severity'] ?? null,
            'rule_id' => isset($data['rule_id']) ? (int) $data['rule_id'] : null,
            'search' => isset($data['search']) ? trim($data['search']) : null,
        ];
    }
}
