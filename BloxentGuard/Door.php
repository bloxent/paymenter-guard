<?php

namespace Paymenter\Extensions\Others\BloxentGuard;

use App\Actions\Auth\Login;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Paymenter\Extensions\Others\BloxentGuard\Models\Block;

/**
 * Takes the place of the shop's own way in. Whoever needs a second step is not signed in at all before it is done:
 * there is no page that has to be locked, because there is no session.
 */
final class Door extends Login
{
    public function execute(User $user, bool $remember = false): void
    {
        // Somebody of the team is never locked out by a block.
        if (! $user->role_id && Block::for($user, null, request()->ip())) {
            throw ValidationException::withMessages(['email' => __('bxguard::t.blocked'), 'code' => __('bxguard::t.blocked')]);
        }
        // A passkey has signed them in already, and an app for codes was just asked: both are stronger than a letter.
        $proven = Auth::id() === $user->id || ($user->tfa_secret && session('2fa.user_id') === $user->id);
        if (! $proven && ! $user->wasRecentlyCreated && Step::needed($user)) {
            Step::begin($user, $remember);

            return;
        }
        $this->open($user, $remember, true);
    }

    public function open(User $user, bool $remember, bool $trust): void
    {
        parent::execute($user, $remember);
        Browsers::seen($user, $trust);
    }
}
