<?php

namespace Paymenter\Extensions\Others\BloxentGuard;

use App\Models\User;
use App\Models\UserSession;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Paymenter\Extensions\Others\BloxentGuard\Models\Browser;

/** Knows a browser again by a cookie that says nothing about the person. */
final class Browsers
{
    private const string COOKIE = 'bxguard';

    public static int $days = 60;

    /** The print of this browser, or null when it was never here. */
    public static function print(): ?string
    {
        $mark = request()->attributes->get(self::COOKIE) ?? request()->cookie(self::COOKIE);

        return is_string($mark) && preg_match('/^[A-Za-z0-9]{40}$/', $mark) ? hash('sha256', $mark) : null;
    }

    public static function trusted(User $user): bool
    {
        return ($print = self::print()) !== null && Browser::where(['user_id' => $user->id, 'print' => $print])->where('trusted_until', '>', now())->exists();
    }

    /** Somebody got in with this browser. */
    public static function seen(User $user, bool $trust): Browser
    {
        if (self::print() === null) {
            request()->attributes->set(self::COOKIE, $mark = Str::random(40));
            Cookie::queue(Cookie::make(self::COOKIE, $mark, 60 * 24 * 400, null, null, request()->isSecure(), true, false, 'lax'));
        }
        $one = Browser::firstOrNew(['user_id' => $user->id, 'print' => self::print()]);
        $one->fill(['name' => (new UserSession(['user_agent' => mb_substr((string) request()->userAgent(), 0, 512)]))->formatted_device, 'ip_address' => request()->ip(), 'last_at' => now()]);
        if ($trust) {
            $one->trusted_until = now()->addDays(self::$days);
        }
        $one->save();

        return $one;
    }

    /** After a new password or address no browser is trusted any more. */
    public static function forget(User $user): void
    {
        Browser::where('user_id', $user->id)->update(['trusted_until' => null]);
    }
}
