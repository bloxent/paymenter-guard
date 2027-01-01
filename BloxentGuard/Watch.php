<?php

namespace Paymenter\Extensions\Others\BloxentGuard;

use App\Classes\Cart;
use App\Exceptions\DisplayException;
use App\Helpers\NotificationHelper;
use App\Models\Order;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Paymenter\Extensions\Others\BloxentGuard\Models\Block;
use Paymenter\Extensions\Others\BloxentGuard\Models\Finding;
use Paymenter\Extensions\Others\BloxentGuard\Models\Person;

/** Looks at new accounts and at orders. */
final class Watch
{
    /** @var array{vpn: string, throwaway: bool, note: int, stop: int, sum: float, products: list<int>, first: bool} */
    public static array $settings = ['vpn' => 'points', 'throwaway' => false, 'note' => 30, 'stop' => 70, 'sum' => 0.0, 'products' => [], 'first' => false];

    /** Somebody makes an account for themself. Accounts made by the team or by a program are never refused. */
    public static function joins(User $user): void
    {
        if (Auth::check() || request()->is('api/*') || (app()->runningInConsole() && ! app()->bound('bxguard.test'))) {
            return;
        }
        $why = match (true) {
            Block::for(null, $user->email, request()->ip()) !== null => 'blocked',
            self::$settings['throwaway'] && Mailbox::thrownAway((string) $user->email) => 'no_throwaway',
            self::$settings['vpn'] === 'refuse' && Address::of(request()->ip())['vpn'] => 'no_vpn',
            default => null,
        };
        if ($why) {
            throw ValidationException::withMessages(['email' => __("bxguard::t.$why")]);
        }
    }

    /** Somebody orders for themself. What stops here has cost nobody anything yet. */
    public static function orders(Order $order): void
    {
        $user = Auth::user();
        if (! $user || $user->id !== (int) $order->user_id || $user->role_id || request()->is('admin/*', 'api/*')) {
            return;
        }
        if (Block::for($user, null, request()->ip())) {
            throw new DisplayException(__('bxguard::t.blocked'));
        }
        if (Person::find($user->id)?->is_fine) {
            return;
        }
        ['points' => $points, 'reasons' => $reasons] = Score::of($user, $ip = request()->ip());
        $reasons += $rules = self::rules($user);
        $stop = $rules || (self::$settings['stop'] > 0 && $points >= self::$settings['stop']);
        if ($stop && Person::where('user_id', $user->id)->where('passes', '>', 0)->decrement('passes')) {
            // Allowed for this one. When the order is taken back, so is this.
            return;
        }
        if (! $stop && (self::$settings['note'] <= 0 || $points < self::$settings['note'])) {
            return;
        }
        // The order may be taken back with everything written until then, so this is written after it.
        app()->terminating(fn () => self::note($user, $points, $reasons, $ip, $stop));
        if ($stop) {
            throw new DisplayException(__('bxguard::t.wait'));
        }
    }

    /**
     * What the shop wants to see first, however good somebody looks.
     *
     * @return array<string, int>
     */
    private static function rules(User $user): array
    {
        $items = Cart::get()->items ?? collect();
        $want = self::$settings;
        $sum = ($want['sum'] ?? 0) > 0 ? $items->sum(fn ($one): float => (float) $one->price->total * $one->quantity) : 0;

        return array_map(fn (): int => 0, array_filter([
            'sum' => ($want['sum'] ?? 0) > 0 && $sum >= $want['sum'],
            'product' => $items->contains(fn ($one): bool => in_array((int) $one->product_id, $want['products'] ?? [], true)),
            'first' => ($want['first'] ?? false) && Order::where('user_id', $user->id)->doesntExist(),
        ]));
    }

    public static function note(User $user, int $points, array $reasons, ?string $ip, bool $stop): void
    {
        $one = Finding::firstOrNew(['user_id' => $user->id, 'state' => 'open']);
        $tell = $stop && ! $one->is_stopped;
        $one->fill(['points' => max($points, (int) $one->points), 'reasons' => $reasons + ($one->reasons ?? []), 'ip_address' => $ip, 'is_stopped' => $stop || $one->is_stopped, 'times' => (int) $one->times + 1])->save();
        if ($tell) {
            NotificationHelper::sendSystemEmailNotification('An order waits for you', '<p>'.e($user->email).' wanted to order and was asked to wait.'.($points ? " It has $points points." : '').' <a href="'.e(url('/admin/bloxent-guard-findings')).'">Look at it</a></p>');
        }
    }

    public static function allow(Finding $one, User $by, bool $once = false): void
    {
        DB::transaction(function () use ($one, $by, $once): void {
            Person::updateOrCreate(['user_id' => $one->user_id], $once ? ['passes' => 1] : ['is_fine' => true]);
            $one->update(['state' => 'allowed', 'decided_by' => $by->id, 'decided_at' => now()]);
        });
        if ($one->is_stopped && $one->user) {
            NotificationHelper::sendNotification('bxguard_allowed', [], $one->user);
        }
    }

    public static function block(User $user, ?User $by, ?string $note = null, mixed $until = null): Block
    {
        $user->role_id && throw new Refused('team');

        return DB::transaction(function () use ($user, $by, $note, $until): Block {
            Person::where('user_id', $user->id)->update(['is_fine' => false, 'passes' => 0]);
            Finding::where(['user_id' => $user->id, 'state' => 'open'])->update(['state' => 'blocked', 'decided_by' => $by?->id, 'decided_at' => now()]);
            UserSession::where('user_id', $user->id)->delete();
            Browsers::forget($user);

            return Block::updateOrCreate(['kind' => 'person', 'user_id' => $user->id], ['value' => $user->email, 'note' => $note, 'until' => $until]);
        });
    }
}
