<?php

namespace App\Http\Resources;

use App\Models\Dialog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Dialog
 */
class DialogResource extends JsonResource
{
    use PresentsEnums;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'channel' => $this->enum($this->channel),
            'outcome' => $this->enum($this->outcome),
            'manager' => ['id' => $this->manager->id, 'name' => $this->manager->name],
            'client' => ['id' => $this->client->id, 'name' => $this->client->name, 'contact' => $this->client->contact],
            'started_at' => $this->started_at->toIso8601String(),
            'last_message_at' => $this->last_message_at?->toIso8601String(),
            'analyzed_at' => $this->analyzed_at?->toIso8601String(),
        ];
    }
}
