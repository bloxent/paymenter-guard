<?php

namespace Paymenter\Extensions\Others\BloxentGuard\Livewire;

use App\Livewire\Component;
use App\Models\User;
use App\Traits\Captchable;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Paymenter\Extensions\Others\BloxentGuard\Mailbox;
use Paymenter\Extensions\Others\BloxentGuard\Refused;
use Paymenter\Extensions\Others\BloxentGuard\Step;

/** Signs somebody in by a link in a letter. The answer is the same whether there is such an account or not. */
class Link extends Component
{
    use Captchable;

    public string $email = '';

    #[Locked]
    public bool $sent = false;

    public function send(): void
    {
        $this->captcha();
        $this->validate(['email' => 'required|email|max:255']);
        $mail = Mailbox::plain($this->email);
        foreach (['bxguard:ask:'.request()->ip() => 10, 'bxguard:ask:'.hash('sha256', $mail) => 3] as $key => $tries) {
            if (! RateLimiter::attempt($key, $tries, fn (): bool => true, 900)) {
                $this->addError('email', __('bxguard::t.slow'));

                return;
            }
        }
        $user = User::where('email', $mail)->first();
        if ($user) {
            // After the answer, so that nobody can tell from its time that the account exists.
            app()->terminating(function () use ($user): void {
                try {
                    Step::post($user, 'link', ['url' => Step::link($user), 'minutes' => 15]);
                } catch (Refused) {
                    // Is written down where it happened.
                }
            });
        }
        $this->sent = true;
    }

    public function render()
    {
        return view('bxguard::link')->layoutData(['title' => __('bxguard::t.link_title')]);
    }
}
