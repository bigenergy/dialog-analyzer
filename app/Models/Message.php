<?php

namespace App\Models;

use App\Enums\MessageSender;
use Database\Factories\MessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $dialog_id
 * @property int $position
 * @property MessageSender $sender
 * @property string $body
 * @property Carbon $sent_at
 */
class Message extends Model
{
    /** @use HasFactory<MessageFactory> */
    use HasFactory;

    protected $fillable = ['dialog_id', 'position', 'sender', 'body', 'sent_at'];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'sender' => MessageSender::class,
            'sent_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Dialog, $this> */
    public function dialog(): BelongsTo
    {
        return $this->belongsTo(Dialog::class);
    }
}
