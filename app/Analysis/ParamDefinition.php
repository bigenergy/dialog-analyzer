<?php

namespace App\Analysis;

use App\Analysis\Exceptions\InvalidRuleConfigurationException;
use App\Analysis\Support\KeywordMatcher;
use Illuminate\Validation\Rule;

/**
 * Описание параметра детектора. Из одного описания строятся:
 * правила валидации формы, поле в интерфейсе и приведение сохранённого значения к нужному типу.
 */
final readonly class ParamDefinition
{
    /**
     * @param  array<string, string>  $options  значение => подпись (для Choice)
     */
    private function __construct(
        public string $name,
        public ParamType $type,
        public string $label,
        public mixed $default = null,
        public ?string $help = null,
        public array $options = [],
        public ?int $min = null,
        public ?int $max = null,
    ) {}

    public static function integer(string $name, string $label, int $default, int $min, int $max, ?string $help = null): self
    {
        return new self($name, ParamType::Integer, $label, $default, $help, min: $min, max: $max);
    }

    /**
     * Список слов или фраз. Обязателен и не может быть пустым.
     */
    public static function keywords(string $name, string $label, ?string $help = null): self
    {
        return new self($name, ParamType::Keywords, $label, [], $help, min: 1, max: 50);
    }

    /**
     * @param  array<string, string>  $options
     */
    public static function choice(string $name, string $label, array $options, string $default, ?string $help = null): self
    {
        return new self($name, ParamType::Choice, $label, $default, $help, $options);
    }

    public static function boolean(string $name, string $label, bool $default, ?string $help = null): self
    {
        return new self($name, ParamType::Boolean, $label, $default, $help);
    }

    /**
     * Правила валидации для поля params.<name> формы правила.
     *
     * @return array<string, list<mixed>>
     */
    public function validationRules(string $prefix = 'params'): array
    {
        $key = "{$prefix}.{$this->name}";

        return match ($this->type) {
            ParamType::Integer => [$key => ['required', 'integer', "min:{$this->min}", "max:{$this->max}"]],
            ParamType::Keywords => [
                $key => ['required', 'array', "min:{$this->min}", "max:{$this->max}"],
                "{$key}.*" => ['required', 'string', 'min:2', 'max:60', 'distinct:ignore_case'],
            ],
            ParamType::Choice => [$key => ['required', 'string', Rule::in(array_keys($this->options))]],
            ParamType::Boolean => [$key => ['required', 'boolean']],
        };
    }

    /**
     * Привести сохранённое значение к типу параметра. Отсутствующее значение заменяется значением по умолчанию.
     *
     * @throws InvalidRuleConfigurationException если значение нельзя использовать
     */
    public function resolve(mixed $raw): mixed
    {
        $value = $raw ?? $this->default;

        return match ($this->type) {
            ParamType::Integer => $this->resolveInteger($value),
            ParamType::Keywords => $this->resolveKeywords($value),
            ParamType::Choice => $this->resolveChoice($value),
            ParamType::Boolean => filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE)
                ?? throw new InvalidRuleConfigurationException("Параметр «{$this->name}» должен быть логическим."),
        };
    }

    /**
     * @param  list<self>  $definitions
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    public static function resolveAll(array $definitions, array $raw): array
    {
        $resolved = [];

        foreach ($definitions as $definition) {
            $resolved[$definition->name] = $definition->resolve($raw[$definition->name] ?? null);
        }

        return $resolved;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'type' => $this->type->value,
            'label' => $this->label,
            'help' => $this->help,
            'default' => $this->default,
            'options' => array_map(
                fn (string $value, string $label) => ['value' => $value, 'label' => $label],
                array_keys($this->options),
                array_values($this->options),
            ),
            'min' => $this->min,
            'max' => $this->max,
        ];
    }

    private function resolveInteger(mixed $value): int
    {
        $int = filter_var($value, FILTER_VALIDATE_INT);

        if ($int === false || $int < $this->min || $int > $this->max) {
            throw new InvalidRuleConfigurationException(
                "Параметр «{$this->name}» должен быть целым числом от {$this->min} до {$this->max}."
            );
        }

        return $int;
    }

    /** @return list<string> */
    private function resolveKeywords(mixed $value): array
    {
        $keywords = is_array($value) ? $value : [];
        $keywords = array_values(array_unique(array_filter(
            array_map(fn ($k) => is_string($k) ? KeywordMatcher::normalize($k) : '', $keywords),
            fn (string $k) => $k !== '',
        )));

        if ($keywords === []) {
            throw new InvalidRuleConfigurationException("Параметр «{$this->name}»: нужен хотя бы один непустой элемент.");
        }

        return $keywords;
    }

    private function resolveChoice(mixed $value): string
    {
        if (! is_string($value) || ! array_key_exists($value, $this->options)) {
            throw new InvalidRuleConfigurationException(
                "Параметр «{$this->name}» должен быть одним из: ".implode(', ', array_keys($this->options)).'.'
            );
        }

        return $value;
    }
}
