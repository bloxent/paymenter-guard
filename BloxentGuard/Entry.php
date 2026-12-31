<?php

namespace Paymenter\Extensions\Others\BloxentGuard;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

final class Entry
{
    /** Opening the link signs nobody in: programs that look through letters open links too. */
    public function ask(string $token): View
    {
        return Step::linked($token, false) ? view('bxguard::enter', ['token' => $token, 'why' => null]) : self::no('link_old');
    }

    public function enter(string $token): View|RedirectResponse
    {
        if (! $found = Step::linked($token, true)) {
            return self::no('link_old');
        }
        ['user' => $user, 'remember' => $remember] = $found;
        if (! $user->role_id && Models\Block::for($user, null, request()->ip())) {
            return self::no('blocked');
        }
        // The letter was one step. Who has an app for codes is asked for that one too.
        if ($user->tfa_secret) {
            session()->put('2fa', ['user_id' => $user->id, 'remember' => $remember, 'expires' => now()->addMinutes(5)]);

            return redirect()->route('2fa');
        }
        (new Door)->open($user, $remember, true);
        // Whoever reads the letters has the address.
        $user->hasVerifiedEmail() || $user->markEmailAsVerified();

        return redirect()->intended(route('dashboard'));
    }

    public function data(Request $request): Response
    {
        abort_unless($request->session()->pull('bxguard.data') === $request->user()->id, 403);

        return response()->streamDownload(function () use ($request): void {
            echo json_encode(Data::of($request->user()), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        }, 'my-data-'.now()->format('Y-m-d').'.json', ['Content-Type' => 'application/json; charset=utf-8', 'Cache-Control' => 'no-store']);
    }

    private static function no(string $why): View
    {
        return view('bxguard::enter', ['token' => null, 'why' => $why]);
    }
}
