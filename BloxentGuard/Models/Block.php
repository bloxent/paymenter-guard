<?php

namespace Paymenter\Extensions\Others\BloxentGuard\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Paymenter\Extensions\Others\BloxentGuard\Address;
use Paymenter\Extensions\Others\BloxentGuard\Mailbox;

class Block extends Model
{
    public const array KINDS = ['person' => 'A customer', 'mail' => 'An e-mail address or a domain', 'network' => 'An IP address or a network', 'country' => 'A country'];

    protected $table = 'ext_bloxent_guard_blocks';

    protected $guarded = [];

    protected $casts = ['until' => 'datetime'];

    public function scopeNow(Builder $query): void
    {
        $query->where(fn ($q) => $q->whereNull('until')->orWhere('until', '>', now()));
    }

    /** What is wrong with a value of this kind, or null. */
    public static function wrong(string $kind, string $value): ?string
    {
        return match ($kind) {
            'person' => User::where('email', $value)->exists() ? null : 'Nobody has this address.',
            'mail' => preg_match('/^(?:[^@\s]+@)?(?:[\pL\pN-]+\.)+[\pL\pN-]{2,}$/u', $value) ? null : 'For example someone@example.com or example.com.',
            'network' => Address::network($value) ? null : 'For example 203.0.113.7 or 203.0.113.0/24. Not larger than /8, with IPv6 not larger than /19.',
            'country' => preg_match('/^[A-Z]{2}$/', $value) ? null : 'Two letters, for example DE.',
            default => 'Unknown.',
        };
    }

    /** The block that stops this person, this e-mail address or this place, if there is one. */
    public static function for(?User $user, ?string $mail, ?string $ip): ?self
    {
        $all = self::now()->get();
        if ($all->isEmpty()) {
            return null;
        }
        $mail = Mailbox::plain((string) ($mail ?? $user?->email));
        $country = $ip && $all->contains('kind', 'country') ? Address::of($ip)['country'] : null;

        return $all->first(fn (self $one): bool => match ($one->kind) {
            'person' => $user && $user->id === $one->user_id,
            'mail' => $mail !== '' && Mailbox::matches($mail, $one->value),
            'network' => $ip !== null && Address::within($ip, $one->value),
            'country' => $country === $one->value,
            default => false,
        });
    }
}
