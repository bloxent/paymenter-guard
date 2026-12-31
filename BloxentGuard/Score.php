<?php

namespace Paymenter\Extensions\Others\BloxentGuard;

use App\Enums\InvoiceTransactionStatus;
use App\Models\InvoiceTransaction;
use App\Models\User;
use App\Models\UserAuthenticationLog;
use Illuminate\Support\Collection;
use Paymenter\Extensions\Others\BloxentGuard\Models\Block;
use Paymenter\Extensions\Others\BloxentGuard\Models\Browser;

/** How sure are we that an order is honest? Points with reasons, so the shop sees why. 0 is good, 100 is bad. */
final class Score
{
    public const array POINTS = ['blocked_friend' => 60, 'vpn' => 35, 'throwaway' => 35, 'same_mailbox' => 30, 'same_browser' => 25, 'same_network' => 10, 'country' => 20, 'failed' => 20, 'fresh' => 10];

    /** Other accounts that this person probably has. */
    public static function others(User $user): Collection
    {
        $ids = Browser::whereIn('print', Browser::where('user_id', $user->id)->select('print'))->where('user_id', '!=', $user->id)->distinct()->limit(50)->pluck('user_id');

        return $ids->merge(self::twins($user))->unique()->values();
    }

    /** Accounts with the same mailbox, written another way. */
    private static function twins(User $user): Collection
    {
        $one = Mailbox::one($user->email);
        [, $domain] = explode('@', $one) + [1 => ''];
        [$name] = explode('@', $one);
        // The database finds what may be the same, and the rule above decides.
        $query = User::where('id', '!=', $user->id)->limit(500);
        $domain === 'gmail.com'
            ? $query->where(fn ($q) => $q->where('email', 'like', '%@gmail.com')->orWhere('email', 'like', '%@googlemail.com'))->whereRaw("replace(email, '.', '') like ?", [addcslashes($name, '%_\\').'%'])
            : $query->where('email', 'like', addcslashes($name, '%_\\').'%@'.addcslashes($domain, '%_\\'));

        return $query->get(['id', 'email'])->filter(fn (User $other): bool => Mailbox::one($other->email) === $one)->pluck('id');
    }

    /** @return array{points: int, reasons: array<string, int>} */
    public static function of(User $user, ?string $ip): array
    {
        $place = Address::of($ip);
        $browser = Browser::whereIn('print', Browser::where('user_id', $user->id)->select('print'))->where('user_id', '!=', $user->id)->distinct()->pluck('user_id');
        $twins = self::twins($user);
        $lives = (string) $user->properties()->where('key', 'country')->value('value');
        $is = [
            'blocked_friend' => Block::now()->where('kind', 'person')->whereIn('user_id', $browser->merge($twins))->exists(),
            'vpn' => $place['vpn'],
            'throwaway' => Mailbox::thrownAway($user->email),
            'same_mailbox' => $twins->isNotEmpty(),
            // Two in a family are nothing special, three accounts are.
            'same_browser' => $browser->count() >= 2,
            'same_network' => $ip !== null && UserAuthenticationLog::where('ip_address', $ip)->where('user_id', '!=', $user->id)->where('created_at', '>', now()->subDays(30))->distinct()->count('user_id') >= 3,
            'country' => $place['country'] !== null && $lives !== '' && ! self::same($place['country'], $lives),
            'failed' => InvoiceTransaction::whereHas('invoice', fn ($q) => $q->where('user_id', $user->id))->where('status', InvoiceTransactionStatus::Failed)->where('created_at', '>', now()->subDay())->count() >= 3,
            'fresh' => $user->created_at?->gt(now()->subHour()) ?? false,
        ];
        $reasons = array_intersect_key(self::POINTS, array_filter($is));

        return ['points' => min(100, array_sum($reasons)), 'reasons' => $reasons];
    }

    /** "AT" and "Austria" are the same. What we cannot read counts as the same. */
    private static function same(string $code, string $written): bool
    {
        $written = trim($written);
        if (strlen($written) === 2) {
            return strcasecmp($code, $written) === 0;
        }

        return ! class_exists(\Locale::class) || strcasecmp((string) \Locale::getDisplayRegion("-$code", 'en'), $written) === 0;
    }
}
