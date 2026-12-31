<?php

namespace Paymenter\Extensions\Others\BloxentGuard\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Somebody the guard was not sure about: why, and what the shop decided. */
class Finding extends Model
{
    protected $table = 'ext_bloxent_guard_findings';

    protected $guarded = [];

    protected $casts = ['reasons' => 'array', 'decided_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
