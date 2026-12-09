<?php

namespace App\Http\Resources;

use App\Models\DialogEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DialogEvent
 */
class DialogEventResource extends JsonResource
{
    use PresentsEnums;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'severity' => $this->enum($this->severity),
            'summary' => $this->summary,
            'context' => (object) $this->context,
            'rule' => [
                'id' => $this->rule->id,
                'code' => $this->rule->code,
                'name' => $this->rule->name,
                'description' => $this->rule->description,
            ],
            'message_ids' => $this->messages->pluck('id')->all(),
            'message_positions' => $this->messages->pluck('position')->all(),
            'detected_at' => $this->detected_at->toIso8601String(),
        ];
    }
}
