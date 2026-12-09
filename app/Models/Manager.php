<?php

namespace App\Models;

use Database\Factories\ManagerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Менеджер отдела продаж, чьи диалоги анализируются.
 */
class Manager extends Model
{
    /** @use HasFactory<ManagerFactory> */
    use HasFactory;

    protected $fillable = ['name', 'email'];

    /** @return HasMany<Dialog, $this> */
    public function dialogs(): HasMany
    {
        return $this->hasMany(Dialog::class);
    }
}
