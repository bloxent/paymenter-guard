<?php

namespace Paymenter\Extensions\Others\BloxentGuard\Models;

use Illuminate\Database\Eloquent\Model;

/** What one person chose, and whether the shop said that they are all right. */
class Person extends Model
{
    protected $table = 'ext_bloxent_guard_people';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = ['is_fine' => 'boolean'];
}
