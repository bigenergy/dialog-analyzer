<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    /** @use HasFactory<\Database\Factories\ClientFactory> */
    use HasFactory;

    protected $fillable = ['name', 'contact'];

    /** @return HasMany<Dialog, $this> */
    public function dialogs(): HasMany
    {
        return $this->hasMany(Dialog::class);
    }
}
