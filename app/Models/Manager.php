<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Менеджер отдела продаж, чьи диалоги анализируются.
 */
class Manager extends Model
{
    /** @use HasFactory<\Database\Factories\ManagerFactory> */
    use HasFactory;

    protected $fillable = ['name', 'email'];

    /** @return HasMany<Dialog, $this> */
    public function dialogs(): HasMany
    {
        return $this->hasMany(Dialog::class);
    }
}
