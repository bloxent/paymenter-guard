<?php

namespace Paymenter\Extensions\Others\BloxentGuard\Livewire;

use App\Livewire\Component;
use App\Models\User;
use Paymenter\Extensions\Others\BloxentGuard\Refused;
use Paymenter\Extensions\Others\BloxentGuard\Step;

/** Asks for the code from the letter. Nobody is signed in here yet. */
class Second extends Component
{
    public string $code = '';

    public function mount()
    {
        if (auth()->check() || ! Step::waiting()) {
            return $this->redirect(route(auth()->check() ? 'dashboard' : 'login'), true);
        }
    }

    public function enter()
    {
        $this->validate(['code' => 'required|string|max:20'], attributes: ['code' => __('bxguard::t.code')]);
        try {
            $to = Step::finish($this->code);
        } catch (Refused $e) {
            $this->reset('code');
            $this->addError('code', __('bxguard::t.'.$e->getMessage()));

            return;
        }

        return $this->redirect($to, navigate: ! str_starts_with($to, url('/admin')));
    }

    public function again(): void
    {
        $this->resetErrorBag();
        try {
            Step::send();
            $this->notify(__('bxguard::t.sent_again'));
        } catch (Refused $e) {
            $this->addError('code', __('bxguard::t.'.$e->getMessage()));
        }
    }

    public function other()
    {
        Step::leave();

        return $this->redirect(route('login'), true);
    }

    public function render()
    {
        $now = Step::waiting();
        $mail = (string) User::find($now['user'] ?? 0)?->email;
        // Enough to know which mailbox, not enough to learn the address.
        [$name, $domain] = explode('@', $mail) + ['', ''];

        return view('bxguard::second', ['mail' => $mail === '' ? '' : mb_substr($name, 0, 2).'…@'.$domain, 'sent' => isset($now['code'])])->layoutData(['title' => __('bxguard::t.second_title')]);
    }
}
