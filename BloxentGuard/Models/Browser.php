<?php

namespace Paymenter\Extensions\Others\BloxentGuard\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A browser somebody signed in with. The cookie in it is never kept here, only its print. */
class Browser extends Model
{
    protected $table = 'ext_bloxent_guard_browsers';

    protected $guarded = [];

    protected $casts = ['trusted_until' => 'datetime', 'last_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
