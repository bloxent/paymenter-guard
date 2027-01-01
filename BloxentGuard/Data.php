<?php

namespace Paymenter\Extensions\Others\BloxentGuard;

use App\Helpers\ExtensionHelper;
use App\Models\BillingAgreement;
use App\Models\Invoice;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Paymenter\Extensions\Others\BloxentGuard\Models\Wish;
use Throwable;

/** What the shop knows about somebody: to take along, and to be forgotten. */
final class Data
{
    public static int $days = 14;

    /** Everything about a person that is theirs to have. No secrets of the shop, and nothing about anybody else. */
    public static function of(User $user): array
    {
        $rows = fn (string $table, array $columns, string $key = 'user_id'): array => DB::table($table)->where($key, $user->id)->orderBy($columns[0])->get($columns)->map(fn ($one): array => (array) $one)->all();
        $invoices = Invoice::where('user_id', $user->id)->pluck('id');
        $tickets = DB::table('tickets')->where('user_id', $user->id)->pluck('id');
        $all = [
            'made' => now()->toIso8601String(), 'shop' => config('app.name'), 'address' => url('/'),
            'account' => $user->only(['id', 'first_name', 'last_name', 'email', 'email_verified_at', 'created_at', 'updated_at']),
            'details' => $user->properties()->get(['key', 'value'])->pluck('value', 'key')->all(),
            'orders' => $rows('orders', ['id', 'currency_code', 'created_at']),
            'services' => Service::where('user_id', $user->id)->with('product:id,name')->get()->map(fn (Service $one): array => ['product' => $one->product?->name] + $one->only(['id', 'label', 'status', 'price', 'currency_code', 'quantity', 'expires_at', 'created_at']))->all(),
            'invoices' => $rows('invoices', ['id', 'number', 'status', 'currency_code', 'due_at', 'created_at']),
            'invoice_lines' => DB::table('invoice_items')->whereIn('invoice_id', $invoices)->get(['invoice_id', 'description', 'price', 'quantity'])->map(fn ($one): array => (array) $one)->all(),
            'payments' => DB::table('invoice_transactions')->whereIn('invoice_id', $invoices)->get(['invoice_id', 'amount', 'status', 'transaction_id', 'created_at'])->map(fn ($one): array => (array) $one)->all(),
            'invoice_addresses' => DB::table('invoice_snapshots')->whereIn('invoice_id', $invoices)->get(['invoice_id', 'name', 'properties'])->map(fn ($one): array => ['properties' => json_decode((string) $one->properties, true)] + (array) $one)->all(),
            'credit' => $rows('credits', ['currency_code', 'amount']),
            'tickets' => $rows('tickets', ['id', 'subject', 'status', 'created_at']),
            // Answers of the team belong to the talk, but not the name of who wrote them.
            'ticket_messages' => DB::table('ticket_messages')->whereIn('ticket_id', $tickets)->orderBy('id')->get(['ticket_id', 'user_id', 'message', 'created_at'])->map(fn ($one): array => ['ticket_id' => $one->ticket_id, 'from' => (int) $one->user_id === $user->id ? 'you' : 'shop', 'message' => $one->message, 'created_at' => $one->created_at])->all(),
            'letters' => $rows('email_logs', ['subject', 'to', 'sent_at']),
            'notifications' => $rows('notifications', ['title', 'body', 'created_at']),
            'signed_in_from' => $rows('user_authentication_logs', ['ip_address', 'created_at', 'last_used_at']),
            'sessions' => $rows('user_sessions', ['ip_address', 'user_agent', 'last_activity']),
            'browsers' => $rows('ext_bloxent_guard_browsers', ['name', 'ip_address', 'created_at', 'last_at']),
        ];
        // Others may add what they know: Event::listen('bxguard.data', fn (User $user) => ['name' => [...]]).
        foreach (array_filter(event('bxguard.data', [$user]), is_array(...)) as $more) {
            $all += $more;
        }

        return $all;
    }

    /** Why somebody cannot go yet, or null. */
    public static function holds(User $user): ?string
    {
        return match (true) {
            (bool) $user->role_id => 'team',
            Service::where('user_id', $user->id)->whereIn('status', [Service::STATUS_ACTIVE, Service::STATUS_SUSPENDED])->exists() => 'has_services',
            Invoice::where('user_id', $user->id)->where('status', Invoice::STATUS_PENDING)->exists() => 'has_bills',
            default => null,
        };
    }

    public static function wish(User $user): Wish
    {
        if ($why = self::holds($user)) {
            throw new Refused($why);
        }

        return DB::transaction(function () use ($user): Wish {
            User::whereKey($user->id)->lockForUpdate()->first();

            return Wish::firstOrCreate(['user_id' => $user->id, 'state' => 'waiting'], ['due_at' => now()->addDays(self::$days)]);
        });
    }

    /** Every day: whoever waited long enough is forgotten, one after the other, and one that fails stops no other. */
    public static function run(): int
    {
        $done = 0;
        foreach (Wish::where('state', 'waiting')->where('due_at', '<=', now())->with('user')->get() as $wish) {
            try {
                self::forget($wish) && $done++;
            } catch (Throwable $e) {
                Log::error("Bloxent Guard could not forget wish $wish->id: ".$e->getMessage());
            }
        }

        return $done;
    }

    /**
     * The person goes, the numbers stay: bills must be kept by law, and they keep the address that was printed on them.
     * Everything else that says who it was is deleted.
     */
    public static function forget(Wish $wish): bool
    {
        $user = $wish->user;
        if (! $user) {
            $wish->update(['state' => 'done', 'done_at' => now()]);

            return true;
        }
        if ($wish->kind === 'empty' && ! Clean::stays($wish)) {
            $wish->update(['state' => 'taken_back', 'done_at' => now()]);

            return false;
        }
        if ($why = self::holds($user)) {
            $wish->update(['note' => $why]);

            return false;
        }
        // Agreements to pay end at the provider first; if one cannot be reached, nothing is deleted yet.
        foreach (BillingAgreement::where('user_id', $user->id)->with('gateway')->get() as $agreement) {
            $agreement->gateway && ExtensionHelper::cancelBillingAgreement($agreement);
        }
        $mail = $user->email;
        $id = $user->id;
        DB::transaction(function () use ($user, $wish, $id, $mail): void {
            // Straight to the tables: a change through the model would write the old name into the history of changes.
            foreach (['api_keys', 'carts', 'notifications', 'notification_preferences', 'notification_subscriptions', 'oauth_auth_codes', 'passkeys', 'sessions', 'user_authentication_logs', 'user_sessions', 'email_logs', 'credits', 'audit_logs', 'ext_bloxent_guard_browsers', 'ext_bloxent_guard_people', 'ext_bloxent_guard_findings', 'ext_bloxent_guard_numbers'] as $table) {
                Schema::hasTable($table) && DB::table($table)->where('user_id', $id)->delete();
            }
            DB::table('oauth_access_tokens')->where('user_id', $id)->update(['revoked' => true]);
            DB::table('billing_agreements')->where('user_id', $id)->update(['external_reference' => 'deleted', 'name' => 'deleted', 'deleted_at' => now()]);
            DB::table('password_reset_tokens')->where('email', $mail)->delete();
            DB::table('email_logs')->where('to', $mail)->delete();
            $properties = DB::table('properties')->where('model_type', $user->getMorphClass())->where('model_id', $id);
            DB::table('audits')->where('auditable_type', (new \App\Models\Property)->getMorphClass())->whereIn('auditable_id', $properties->clone()->pluck('id'))->delete();
            $properties->delete();
            DB::table('audits')->where(fn ($q) => $q->where('user_id', $id)->orWhere(fn ($q) => $q->where('auditable_type', $user->getMorphClass())->where('auditable_id', $id)))->delete();
            $tickets = DB::table('tickets')->where('user_id', $id)->pluck('id');
            $messages = DB::table('ticket_messages')->whereIn('ticket_id', $tickets)->pluck('id');
            $files = \App\Models\TicketMessageAttachment::whereIn('ticket_message_id', $messages)->get();
            $files->each->delete();
            // The files themselves only when the rest is sure.
            DB::afterCommit(fn () => File::delete($files->pluck('local_path')->all()));
            DB::table('ticket_messages')->whereIn('ticket_id', $tickets)->update(['message' => '…']);
            DB::table('tickets')->where('user_id', $id)->update(['subject' => '…', 'status' => 'closed']);
            DB::table('users')->where('id', $id)->update(['first_name' => 'Deleted', 'last_name' => 'account', 'email' => "deleted-$id@deleted.invalid", 'email_verified_at' => null, 'password' => bcrypt(Str::random(40)), 'tfa_secret' => null, 'updated_at' => now()]);
            event('bxguard.forget', [$user, $mail]);
            $wish->update(['state' => 'done', 'done_at' => now(), 'note' => null]);
        });
        if ($wish->kind === 'empty') {
            // They were told before, and no bill is left to speak about.
            return true;
        }
        try {
            Step::post($mail, 'gone');
        } catch (Refused) {
            // They are gone all the same.
        }

        return true;
    }
}
