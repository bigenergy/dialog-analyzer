<?php

namespace App\Http\Resources;

use App\Analysis\DetectorRegistry;
use App\Models\AnalysisRule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AnalysisRule
 */
class AnalysisRuleResource extends JsonResource
{
    use PresentsEnums;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $registry = app(DetectorRegistry::class);
        $known = $registry->has($this->detector);

        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'detector' => [
                'key' => $this->detector,
                'name' => $known ? $registry->get($this->detector)->name() : null,
                // Правило ссылается на удалённый из кода детектор: показываем это в интерфейсе.
                'missing' => ! $known,
            ],
            'severity' => $this->enum($this->severity),
            'outcome_filter' => $this->enum($this->outcome_filter),
            'params' => (object) $this->params,
            'is_enabled' => $this->is_enabled,
            'events_count' => $this->whenCounted('events'),
            'dialogs_count' => $this->whenCounted('dialogs'),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
