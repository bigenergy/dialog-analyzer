<?php

namespace App\Models;

use App\Enums\Channel;
use App\Enums\DialogOutcome;
use Database\Factories\DialogFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Диалог менеджера с клиентом.
 *
 * @property int $id
 * @property Channel $channel
 * @property DialogOutcome $outcome
 * @property Carbon $started_at
 * @property Carbon|null $last_message_at
 * @property Carbon|null $analyzed_at
 * @property-read Manager $manager
 * @property-read Client $client
 */
class Dialog extends Model
{
    /** @use HasFactory<DialogFactory> */
    use HasFactory;

    protected $fillable = [
        'manager_id',
        'client_id',
        'title',
        'channel',
        'outcome',
        'started_at',
        'last_message_at',
        'analyzed_at',
    ];

    protected function casts(): array
    {
        return [
            'channel' => Channel::class,
            'outcome' => DialogOutcome::class,
            'started_at' => 'datetime',
            'last_message_at' => 'datetime',
            'analyzed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Manager, $this> */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(Manager::class);
    }

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Сообщения в порядке следования. Порядок задаёт position, а не sent_at.
     *
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('position');
    }

    /** @return HasMany<DialogEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(DialogEvent::class);
    }

    /**
     * Фильтры списка диалогов. Неизвестные и пустые значения игнорируются:
     * их отсекает валидация в контроллере, здесь только построение запроса.
     *
     * @param  Builder<Dialog>  $query
     * @param  array{outcome?: string|null, manager_id?: int|string|null, severity?: string|null, rule_id?: int|string|null, search?: string|null}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['outcome'] ?? null, fn (Builder $q, string $outcome) => $q->where('outcome', $outcome))
            ->when($filters['manager_id'] ?? null, fn (Builder $q, $id) => $q->where('manager_id', $id))
            ->when($filters['severity'] ?? null, fn (Builder $q, string $severity) => $q->whereHas(
                'events', fn (Builder $e) => $e->where('severity', $severity)
            ))
            ->when($filters['rule_id'] ?? null, fn (Builder $q, $ruleId) => $q->whereHas(
                'events', fn (Builder $e) => $e->where('analysis_rule_id', $ruleId)
            ))
            // Явная проверка на пустоту: when() посчитал бы поиск «0» отсутствующим.
            ->when(($filters['search'] ?? '') !== '', fn (Builder $q) => $q->where(function (Builder $q) use ($filters) {
                $search = (string) ($filters['search'] ?? '');
                $like = '%'.addcslashes($search, '%_\\').'%';
                $q->where('title', 'ilike', $like)
                    ->orWhereHas('client', fn (Builder $c) => $c->where('name', 'ilike', $like));
            }));
    }
}
