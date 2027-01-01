<?php

namespace Paymenter\Extensions\Others\BloxentGuard;

use App\Models\User;
use App\Models\UserAuthenticationLog;
use App\Models\UserSession;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Paymenter\Extensions\Others\BloxentGuard\Models\Wish;

/** Accounts that somebody made once and never used. They get a letter, and go when nobody comes back. */
final class Clean
{
    /** Months without a visit. 0: never. */
    public static int $months = 0;

    private const int WARNING = 14;

    /** What everybody leaves behind who only looked. Anything else means that the account was used. */
    private const array NOTHING = ['sessions', 'user_sessions', 'user_authentication_logs', 'notifications', 'notification_preferences', 'notification_subscriptions', 'email_logs', 'audits', 'audit_logs', 'carts', 'credits', 'passkeys', 'oauth_auth_codes', 'oauth_access_tokens',
        'ext_bloxent_guard_browsers', 'ext_bloxent_guard_people', 'ext_bloxent_guard_numbers', 'ext_bloxent_guard_wishes', 'ext_bloxent_letters_sent'];

    /** @var ?array<string, list<string>> table => columns that name a person */
    private static ?array $places = null;

    /** Every table with a person in it, also those of extensions we do not know. */
    private static function places(): array
    {
        return self::$places ??= collect(Schema::getTables(DB::connection()->getDatabaseName()))->pluck('name')->reject(fn (string $one): bool => in_array($one, self::NOTHING, true))->mapWithKeys(function (string $table): array {
            $columns = collect(Schema::getForeignKeys($table))->where('foreign_table', 'users')->flatMap(fn (array $one): array => $one['columns']);
            Schema::hasColumn($table, 'user_id') && $columns->push('user_id');

            return [$table => $columns->unique()->values()->all()];
        })->filter()->all();
    }

    public static function isEmpty(User $user): bool
    {
        if ($user->role_id || DB::table('credits')->where('user_id', $user->id)->where('amount', '!=', 0)->exists()) {
            return false;
        }
        foreach (self::places() as $table => $columns) {
            foreach ($columns as $column) {
                if (DB::table($table)->where($column, $user->id)->exists()) {
                    return false;
                }
            }
        }

        return true;
    }

    /** @param Builder<User> $query */
    private static function away(Builder $query, mixed $since): Builder
    {
        return $query->where('created_at', '<', $since)
            ->whereNotIn('id', UserSession::where('last_activity', '>=', $since)->whereNotNull('user_id')->select('user_id'))
            ->whereNotIn('id', UserAuthenticationLog::where(fn ($q) => $q->where('created_at', '>=', $since)->orWhere('last_used_at', '>=', $since))->whereNotNull('user_id')->select('user_id'));
    }

    /** Whether the one who got the letter is still away, and the account is still empty. */
    public static function stays(Wish $wish): bool
    {
        return ! $wish->user || (self::isEmpty($wish->user) && self::away(User::whereKey($wish->user_id), $wish->created_at)->exists());
    }

    /** Every day some of them, so that no mail server thinks we send rubbish. */
    public static function run(int $most = 100): int
    {
        self::$places = null;
        // Who came back keeps the account.
        Wish::where(['state' => 'waiting', 'kind' => 'empty'])->with('user')->get()->each(fn (Wish $one) => self::$months > 0 && self::stays($one) ?: $one->update(['state' => 'taken_back', 'done_at' => now()]));
        if (self::$months <= 0 || ! Step::works()) {
            return 0;
        }
        $sent = 0;
        $from = 0;
        do {
            $some = self::away(User::whereNull('role_id')->where('email', 'not like', 'deleted-%@deleted.invalid'), now()->subMonths(self::$months))->where('id', '>', $from)
                // Somebody who decided to stay is not asked again for a year.
                ->whereNotIn('id', Wish::where(fn ($q) => $q->where('state', 'waiting')->orWhere('created_at', '>', now()->subYear()))->select('user_id'))->orderBy('id')->limit(200)->get();
            foreach ($some as $user) {
                $from = $user->id;
                if (! self::isEmpty($user)) {
                    continue;
                }
                $wish = Wish::create(['user_id' => $user->id, 'kind' => 'empty', 'state' => 'waiting', 'due_at' => now()->addDays(self::WARNING)]);
                try {
                    Step::post($user, 'empty', ['day' => $wish->due_at->isoFormat('LL'), 'url' => route('login')]);
                } catch (Refused) {
                    // Nobody is deleted who was not told.
                    $wish->delete();

                    return $sent;
                }
                if (++$sent >= $most) {
                    return $sent;
                }
            }
        } while ($some->count() === 200);

        return $sent;
    }
}
