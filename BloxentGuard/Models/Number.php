<?php

namespace Paymenter\Extensions\Others\BloxentGuard\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;

/** The number with which somebody shows on the phone or in a chat that the account is theirs. */
class Number extends Model
{
    public const int MINUTES = 30;

    protected $table = 'ext_bloxent_guard_numbers';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = ['dies_at' => 'datetime', 'used_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** What is kept is of no use to anybody who reads the table. */
    private static function print(string $digits): string
    {
        return hash_hmac('sha256', "bxguard-number:$digits", (string) config('app.key'));
    }

    /** @return array{string, Carbon} shown once, and until when it is good */
    public static function give(User $user): array
    {
        for ($try = 0; ; $try++) {
            $digits = str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
            try {
                $one = self::updateOrCreate(['user_id' => $user->id], ['print' => self::print($digits), 'dies_at' => now()->addMinutes(self::MINUTES), 'used_at' => null, 'used_by' => null]);

                return [$digits, $one->dies_at];
            } catch (UniqueConstraintViolationException $e) {
                // Somebody else has this one.
                $try < 5 || throw $e;
            }
        }
    }

    /** Whoever has this number now, or nobody. The person sees on their page that it was used. */
    public static function whose(string $digits, User $by): ?self
    {
        $digits = (string) preg_replace('/\D/', '', strtr($digits, \Paymenter\Extensions\Others\BloxentGuard\Step::NUMBERS));
        $one = strlen($digits) === 8 ? self::where('print', self::print($digits))->where('dies_at', '>', now())->with('user')->first() : null;
        $one?->update(['used_at' => now(), 'used_by' => $by->id]);

        return $one;
    }
}
