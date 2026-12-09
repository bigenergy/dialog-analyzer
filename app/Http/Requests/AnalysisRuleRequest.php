<?php

namespace App\Http\Requests;

use App\Analysis\DetectorRegistry;
use App\Analysis\ParamDefinition;
use App\Analysis\ParamType;
use App\Enums\DialogOutcome;
use App\Enums\Severity;
use App\Models\AnalysisRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Создание и изменение правила. Правила для params.* берутся из описания выбранного детектора,
 * поэтому новый детектор не требует правок в этом классе.
 */
class AnalysisRuleRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'detector' => ['required', 'string', Rule::in(array_keys($this->registry()->all()))],
            'severity' => ['required', Rule::enum(Severity::class)],
            'outcome_filter' => ['nullable', Rule::enum(DialogOutcome::class)],
            'is_enabled' => ['required', 'boolean'],
            'params' => ['present', 'array'],
        ];

        // Код — идентификатор правила, после создания не меняется.
        if ($this->isCreating()) {
            $rules['code'] = ['required', 'string', 'max:64', 'regex:/^[a-z][a-z0-9_]*$/', Rule::unique('analysis_rules', 'code')];
        }

        foreach ($this->parameterDefinitions() as $definition) {
            $rules += $definition->validationRules();
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [
            'code' => 'код',
            'name' => 'название',
            'description' => 'описание',
            'detector' => 'тип проверки',
            'severity' => 'критичность',
            'outcome_filter' => 'применять к диалогам',
        ];

        foreach ($this->parameterDefinitions() as $definition) {
            $attributes["params.{$definition->name}"] = mb_strtolower($definition->label);
        }

        return $attributes;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [
            'code.regex' => 'Код: латинские строчные буквы, цифры и «_», начинается с буквы.',
        ];

        // Ошибки отдельных строк списка формулируем про список целиком: в форме это одно поле.
        foreach ($this->parameterDefinitions() as $definition) {
            if ($definition->type === ParamType::Keywords) {
                $label = mb_strtolower($definition->label);
                $messages["params.{$definition->name}.*.distinct"] = "В поле «{$label}» есть повторяющиеся строки.";
                $messages["params.{$definition->name}.*.min"] = "Каждая строка поля «{$label}» — не короче :min символов.";
                $messages["params.{$definition->name}.*.max"] = "Каждая строка поля «{$label}» — не длиннее :max символов.";
                $messages["params.{$definition->name}.*.string"] = "Поле «{$label}» должно содержать текст.";
            }
        }

        return $messages;
    }

    /**
     * Ключевые слова приходят из textarea строкой или массивом: приводим к массиву без пустых строк.
     */
    protected function prepareForValidation(): void
    {
        $params = $this->input('params');

        if (! is_array($params)) {
            return;
        }

        foreach ($this->parameterDefinitions() as $definition) {
            if ($definition->type !== ParamType::Keywords || ! array_key_exists($definition->name, $params)) {
                continue;
            }

            $value = $params[$definition->name];
            $items = is_string($value) ? (preg_split('/\R/u', $value) ?: []) : (array) $value;
            $params[$definition->name] = array_values(array_filter(
                array_map(fn ($item) => is_string($item) ? trim($item) : $item, $items),
                fn ($item) => $item !== '' && $item !== null,
            ));
        }

        $this->merge(['params' => $params]);
    }

    /**
     * Данные для сохранения: в params только параметры выбранного детектора, лишние ключи отбрасываются.
     *
     * @return array<string, mixed>
     */
    public function ruleAttributes(): array
    {
        $data = $this->validated();
        $params = [];

        // resolve() приводит типы так же, как анализатор: «45» из формы сохраняется числом 45.
        foreach ($this->parameterDefinitions() as $definition) {
            $params[$definition->name] = $definition->resolve($data['params'][$definition->name] ?? null);
        }

        return [
            ...collect($data)->only(['code', 'name', 'description', 'detector', 'severity', 'outcome_filter', 'is_enabled'])->all(),
            'params' => $params,
        ];
    }

    /** @return list<ParamDefinition> */
    private function parameterDefinitions(): array
    {
        $key = $this->input('detector');

        return is_string($key) && $this->registry()->has($key)
            ? $this->registry()->get($key)->parameters()
            : [];
    }

    private function isCreating(): bool
    {
        return ! $this->route('rule') instanceof AnalysisRule;
    }

    private function registry(): DetectorRegistry
    {
        return app(DetectorRegistry::class);
    }
}
