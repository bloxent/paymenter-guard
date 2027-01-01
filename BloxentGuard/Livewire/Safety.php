<?php

namespace Paymenter\Extensions\Others\BloxentGuard\Livewire;

use App\Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Paymenter\Extensions\Others\BloxentGuard\Browsers;
use Paymenter\Extensions\Others\BloxentGuard\Data;
use Paymenter\Extensions\Others\BloxentGuard\Models\Browser;
use Paymenter\Extensions\Others\BloxentGuard\Models\Number;
use Paymenter\Extensions\Others\BloxentGuard\Models\Person;
use Paymenter\Extensions\Others\BloxentGuard\Models\Wish;
use Paymenter\Extensions\Others\BloxentGuard\Refused;
use Paymenter\Extensions\Others\BloxentGuard\Step;

/** Under the account: who may come in, what the shop knows, and how to leave. */
class Safety extends Component
{
    public string $step = 'own';

    public string $code = '';

    public string $password = '';

    /** What is asked for right now: a code, or the password for one of the things below. */
    public string $asks = '';

    /** Shown once, right after it was made. */
    #[Locked]
    public string $number = '';

    #[Locked]
    public int $till = 0;

    public function mount(): void
    {
        $this->step = Person::find(Auth::id())?->step ?? 'own';
    }

    public function choose(): void
    {
        $this->validate(['step' => 'required|in:own,new,always']);
        $now = Person::find(Auth::id())?->step ?? 'own';
        if ($this->step === $now) {
            return;
        }
        $order = ['own' => 0, 'new' => 1, 'always' => 2];
        if ($order[$this->step] < $order[$now]) {
            // Less protection is only for the one who knows the password.
            $this->ask('step');

            return;
        }
        if ($now !== 'own') {
            $this->keep();

            return;
        }
        // Whoever turns it on must be able to read the letters, or they lock themself out.
        try {
            $code = Step::code(Auth::user(), 'code');
            session()->put('bxguard.on', ['user' => Auth::id(), 'code' => Hash::make($code), 'dies' => now()->addMinutes(10)->getTimestamp(), 'wrong' => 0]);
            $this->ask('code');
        } catch (Refused $e) {
            $this->addError('step', __('bxguard::t.'.$e->getMessage()));
        }
    }

    public function confirm(): void
    {
        $this->validate(['code' => 'required|string|max:20', 'step' => 'required|in:own,new,always'], attributes: ['code' => __('bxguard::t.code')]);
        try {
            Step::check(session('bxguard.on') ?? ['user' => Auth::id()], $this->code, fn (array $new) => session()->put('bxguard.on', $new));
        } catch (Refused $e) {
            $this->reset('code');
            $this->addError('code', __('bxguard::t.'.$e->getMessage()));

            return;
        }
        session()->forget('bxguard.on');
        $this->keep();
        // This one just proved itself.
        Browsers::seen(Auth::user(), true);
    }

    private function keep(): void
    {
        Person::updateOrCreate(['user_id' => Auth::id()], ['step' => $this->step === 'own' ? null : $this->step]);
        $this->ask('');
        $this->notify(__('bxguard::t.kept'));
    }

    public function ask(string $what): void
    {
        $this->resetErrorBag();
        $this->reset('code', 'password');
        $this->asks = in_array($what, ['code', 'step', 'data', 'leave'], true) ? $what : '';
        if ($this->asks === '') {
            $this->step = Person::find(Auth::id())?->step ?? 'own';
        }
    }

    /** What needs the password. */
    public function sure()
    {
        $this->validate(['password' => 'required|string|max:255'], attributes: ['password' => __('bxguard::t.password')]);
        if (! RateLimiter::attempt('bxguard:sure:'.Auth::id(), 8, fn (): bool => true, 900)) {
            $this->addError('password', __('bxguard::t.slow'));

            return;
        }
        if (! Hash::check($this->password, Auth::user()->password)) {
            $this->reset('password');
            $this->addError('password', __('bxguard::t.password_wrong'));

            return;
        }
        $what = $this->asks;
        if ($what === 'step') {
            $this->validate(['step' => 'required|in:own,new,always']);
            $this->keep();
        } elseif ($what === 'data') {
            session()->put('bxguard.data', Auth::id());
            $this->ask('');

            return $this->redirect(route('bxguard.data'));
        } elseif ($what === 'leave') {
            try {
                $wish = Data::wish(Auth::user());
            } catch (Refused $e) {
                $this->addError('password', __('bxguard::t.'.$e->getMessage()));

                return;
            }
            $this->ask('');
            if ($wish->wasRecentlyCreated) {
                try {
                    Step::post(Auth::user(), 'leave', ['day' => $wish->due_at->isoFormat('LL'), 'url' => route('bxguard.safety')]);
                } catch (Refused) {
                    // The page says the day too.
                }
            }
        }
    }

    public function showNumber(): void
    {
        if (! RateLimiter::attempt('bxguard:number:'.Auth::id(), 10, fn (): bool => true, 3600)) {
            $this->addError('number', __('bxguard::t.slow'));

            return;
        }
        [$this->number, $till] = Number::give(Auth::user());
        $this->till = $till->getTimestamp();
    }

    public function stay(): void
    {
        Wish::where(['user_id' => Auth::id(), 'state' => 'waiting'])->update(['state' => 'taken_back', 'done_at' => now()]);
        $this->notify(__('bxguard::t.stays'));
    }

    public function drop(int $id): void
    {
        Browser::where('user_id', Auth::id())->findOrFail($id)->delete();
        $this->notify(__('bxguard::t.dropped'));
    }

    public function render()
    {
        $user = Auth::user();

        return view('bxguard::safety', [
            'browsers' => Browser::where('user_id', $user->id)->latest('last_at')->limit(30)->get(), 'here' => Browsers::print(),
            'call' => Number::find($user->id),
            'wish' => Wish::where(['user_id' => $user->id, 'state' => 'waiting'])->first(), 'holds' => Data::holds($user),
            'shop' => Step::$settings[$user->role_id ? 'team' : 'people'], 'works' => Step::works(), 'app' => (bool) $user->tfa_secret, 'days' => Data::$days,
        ])->layoutData(['title' => __('bxguard::t.safety'), 'sidebar' => true]);
    }
}
