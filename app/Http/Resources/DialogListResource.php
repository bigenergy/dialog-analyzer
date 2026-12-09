<?php

namespace App\Http\Resources;

use App\Models\Dialog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Строка списка диалогов.
 *
 * @mixin Dialog
 *
 * @property-read int $messages_count
 * @property-read int $high_events_count
 * @property-read int $medium_events_count
 * @property-read int $low_events_count
 */
class DialogListResource extends JsonResource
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
            'client' => ['id' => $this->client->id, 'name' => $this->client->name],
            'last_message_at' => $this->last_message_at?->toIso8601String(),
            'messages_count' => (int) $this->messages_count,
            'events' => [
                'high' => (int) $this->high_events_count,
                'medium' => (int) $this->medium_events_count,
                'low' => (int) $this->low_events_count,
            ],
        ];
    }
}
