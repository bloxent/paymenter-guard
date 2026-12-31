<?php

namespace Paymenter\Extensions\Others\BloxentGuard;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Paymenter\Extensions\Others\BloxentGuard\Mail\Letter;
use Paymenter\Extensions\Others\BloxentGuard\Models\Person;
use Throwable;

/** The second step: a code by letter. And the way in without a password: a link by letter. */
final class Step
{
    private const string PLACE = 'bxguard.step';

    private const int MINUTES = 10;

    /** @var array{people: string, team: string, link: bool} */
    public static array $settings = ['people' => 'own', 'team' => 'own', 'link' => false];

    public static function works(): bool
    {
        return ! config('settings.mail_disable');
    }

    /** What counts for somebody: "own" (nothing), "new" browsers, or "always". The stricter of both wishes wins. */
    public static function rule(User $user): string
    {
        $order = ['own' => 0, 'new' => 1, 'always' => 2];
        $shop = self::$settings[$user->role_id ? 'team' : 'people'];
        $own = Person::find($user->id)?->step ?? 'own';

        return ($order[$own] ?? 0) > ($order[$shop] ?? 0) ? $own : $shop;
    }

    public static function needed(User $user): bool
    {
        // Without letters nobody could come in again.
        return self::works() && match (self::rule($user)) {
            'always' => true, 'new' => ! Browsers::trusted($user), default => false,
        };
    }

    public static function begin(User $user, bool $remember): void
    {
        session()->put(self::PLACE, ['user' => $user->id, 'remember' => $remember, 'to' => session('url.intended'), 'until' => now()->addMinutes(30)->getTimestamp()]);
        try {
            self::send();
        } catch (Refused) {
            // The page says it, and has a button to try again.
        }
    }

    /** @return array{user: int, remember: bool, to: ?string, until: int, code?: string, dies?: int, wrong?: int}|null */
    public static function waiting(): ?array
    {
        $now = session(self::PLACE);

        return is_array($now) && $now['until'] > now()->getTimestamp() ? $now : null;
    }

    public static function leave(): void
    {
        session()->forget(self::PLACE);
    }

    public static function send(): void
    {
        $now = self::waiting() ?? throw new Refused('step_over');
        $user = User::find($now['user']) ?? throw new Refused('step_over');
        $code = self::code($user, 'code');
        session()->put(self::PLACE, ['code' => Hash::make($code), 'dies' => now()->addMinutes(self::MINUTES)->getTimestamp(), 'wrong' => 0] + $now);
    }

    public static function finish(string $code): string
    {
        $now = self::waiting() ?? throw new Refused('step_over');
        self::check($now, $code, function (array $new): void {
            session()->put(self::PLACE, $new);
        });
        $user = User::find($now['user']) ?? throw new Refused('step_over');
        self::leave();
        (new Door)->open($user, $now['remember'], true);
        session()->forget('url.intended');

        return $now['to'] ?: route('dashboard');
    }

    /** Sends a code of six numbers and gives it back. Never more than a few in a short time. */
    public static function code(User $user, string $what): string
    {
        self::works() || throw new Refused('no_letters');
        RateLimiter::attempt("bxguard:send:$user->id", 5, fn (): bool => true, 900) || throw new Refused('slow');
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        self::post($user, $what, ['code' => $code, 'minutes' => self::MINUTES]);

        return $code;
    }

    /** @param array{code?: string, dies?: int, wrong?: int, user: int} $now */
    public static function check(array $now, string $code, callable $keep): void
    {
        RateLimiter::attempt("bxguard:try:{$now['user']}", 15, fn (): bool => true, 900) || throw new Refused('slow');
        $wrong = $now['wrong'] ?? 0;
        if (! isset($now['code']) || $now['dies'] < now()->getTimestamp() || $wrong >= 5) {
            throw new Refused('code_old');
        }
        if (! Hash::check((string) preg_replace('/\D/', '', strtr($code, self::NUMBERS)), $now['code'])) {
            $keep(['wrong' => $wrong + 1] + $now);
            throw new Refused('code_wrong');
        }
    }

    /** Numbers as Arabic and Persian keyboards write them. */
    private const array NUMBERS = ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9'];

    /** A letter with something secret in it: it goes out at once and is written in no log. */
    public static function post(User|string $to, string $what, array $with = []): void
    {
        try {
            Mail::to($to instanceof User ? $to->email : $to)->send(new Letter($what, $with + ['ip' => request()->ip()]));
        } catch (Throwable $e) {
            Log::error('Bloxent Guard could not send a letter: '.$e::class);
            throw new Refused('not_sent');
        }
    }

    /** The address of a page that signs somebody in, once, for fifteen minutes. */
    public static function link(User $user, bool $remember = false): string
    {
        Cache::put('bxguard:link:'.hash('sha256', $token = Str::random(48)), ['user' => $user->id, 'remember' => $remember, 'word' => $user->password], 900);

        return route('bxguard.link', ['token' => $token]);
    }

    public static function linked(string $token, bool $use): ?array
    {
        $key = 'bxguard:link:'.hash('sha256', $token);
        $now = $use ? Cache::pull($key) : Cache::get($key);
        $user = is_array($now) ? User::find($now['user']) : null;

        // A new password ends links from before it.
        return $user && hash_equals($user->password, $now['word']) ? ['user' => $user, 'remember' => $now['remember']] : null;
    }
}
