<?php

namespace App\Models;

use App\Enums\Severity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Событие, найденное правилом в диалоге.
 *
 * @property int $id
 * @property int $dialog_id
 * @property int $analysis_rule_id
 * @property Severity $severity
 * @property string $summary
 * @property array<string, mixed> $context
 * @property Carbon $detected_at
 * @property-read AnalysisRule $rule
 * @property-read Dialog $dialog
 */
class DialogEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'dialog_id',
        'analysis_rule_id',
        'severity',
        'summary',
        'context',
        'detected_at',
    ];

    protected function casts(): array
    {
        return [
            'severity' => Severity::class,
            'context' => 'array',
            'detected_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Dialog, $this> */
    public function dialog(): BelongsTo
    {
        return $this->belongsTo(Dialog::class);
    }

    /** @return BelongsTo<AnalysisRule, $this> */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(AnalysisRule::class, 'analysis_rule_id');
    }

    /**
     * Сообщения, на которые опирается вывод.
     *
     * @return BelongsToMany<Message, $this>
     */
    public function messages(): BelongsToMany
    {
        return $this->belongsToMany(Message::class, 'dialog_event_message')->orderBy('position');
    }
}
