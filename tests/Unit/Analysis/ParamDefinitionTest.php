<?php

namespace Tests\Unit\Analysis;

use App\Analysis\Exceptions\InvalidRuleConfigurationException;
use App\Analysis\ParamDefinition;
use PHPUnit\Framework\TestCase;

class ParamDefinitionTest extends TestCase
{
    public function test_defaults_fill_missing_params(): void
    {
        $definitions = [
            ParamDefinition::integer('threshold_minutes', 'Порог', default: 30, min: 1, max: 100),
            ParamDefinition::boolean('require_question', 'Только вопрос', default: true),
        ];

        $this->assertSame(
            ['threshold_minutes' => 30, 'require_question' => true],
            ParamDefinition::resolveAll($definitions, []),
        );
    }

    public function test_numeric_strings_are_cast(): void
    {
        $definition = ParamDefinition::integer('threshold_minutes', 'Порог', default: 30, min: 1, max: 100);

        $this->assertSame(['threshold_minutes' => 45], ParamDefinition::resolveAll([$definition], ['threshold_minutes' => '45']));
    }

    public function test_out_of_range_integer_is_rejected(): void
    {
        $definition = ParamDefinition::integer('threshold_minutes', 'Порог', default: 30, min: 1, max: 100);

        $this->expectException(InvalidRuleConfigurationException::class);
        ParamDefinition::resolveAll([$definition], ['threshold_minutes' => 0]);
    }

    public function test_unknown_choice_is_rejected(): void
    {
        $definition = ParamDefinition::choice('sender', 'Чьи сообщения', ['client' => 'Клиента'], default: 'client');

        $this->expectException(InvalidRuleConfigurationException::class);
        ParamDefinition::resolveAll([$definition], ['sender' => 'robot']);
    }

    public function test_keywords_without_default_are_required(): void
    {
        $definition = ParamDefinition::keywords('keywords', 'Слова');

        $this->expectException(InvalidRuleConfigurationException::class);
        ParamDefinition::resolveAll([$definition], []);
    }

    public function test_keywords_are_trimmed_and_empty_lines_dropped(): void
    {
        $definition = ParamDefinition::keywords('keywords', 'Слова');

        $this->assertSame(
            ['keywords' => ['дорого', 'скидк']],
            ParamDefinition::resolveAll([$definition], ['keywords' => [' дорого ', '', 'скидк']]),
        );
    }

    public function test_validation_rules_are_prefixed_for_the_form(): void
    {
        $rules = ParamDefinition::keywords('keywords', 'Слова')->validationRules();

        $this->assertArrayHasKey('params.keywords', $rules);
        $this->assertArrayHasKey('params.keywords.*', $rules);
    }
}
