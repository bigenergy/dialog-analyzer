<?php

namespace App\Models;

use App\Enums\DialogOutcome;
use App\Enums\Severity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Правило анализа: какой детектор запускать, с какими параметрами и какой критичностью.
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property string $detector
 * @property Severity $severity
 * @property DialogOutcome|null $outcome_filter
 * @property array<string, mixed> $params
 * @property bool $is_enabled
 */
class AnalysisRule extends Model
{
    /** @use HasFactory<\Database\Factories\AnalysisRuleFactory> */
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'description',
        'detector',
        'severity',
        'outcome_filter',
        'params',
        'is_enabled',
    ];

    protected $attributes = [
        'params' => '{}',
        'is_enabled' => true,
    ];

    protected function casts(): array
    {
        return [
            'severity' => Severity::class,
            'outcome_filter' => DialogOutcome::class,
            'is_enabled' => 'boolean',
        ];
    }

    /**
     * Параметры всегда хранятся JSON-объектом (в базе это проверяет CHECK-ограничение):
     * пустой PHP-массив иначе превратился бы в JSON-массив [].
     *
     * @return Attribute<array<string, mixed>, array<string, mixed>>
     */
    protected function params(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value === null ? [] : (json_decode($value, true) ?: []),
            set: fn (array $value) => json_encode((object) $value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        );
    }

    /** @return HasMany<DialogEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(DialogEvent::class);
    }

    /** @param Builder<AnalysisRule> $query */
    public function scopeEnabled(Builder $query): void
    {
        $query->where('is_enabled', true);
    }

    /**
     * Применимо ли правило к диалогу с таким результатом.
     */
    public function appliesTo(DialogOutcome $outcome): bool
    {
        return $this->outcome_filter === null || $this->outcome_filter === $outcome;
    }
}
