<?php

namespace Paymenter\Extensions\Others\BloxentGuard\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Somebody wants their account deleted, on this day. */
class Wish extends Model
{
    protected $table = 'ext_bloxent_guard_wishes';

    protected $guarded = [];

    protected $casts = ['due_at' => 'datetime', 'done_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
