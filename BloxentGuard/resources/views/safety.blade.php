<div class="bx bx-page">
    @include('bxguard::kit')
    <h1 class="bx-title">{{ __('bxguard::t.safety') }}</h1>
    <div class="bx-two" style="--bx-side: 24rem">
        <div class="bx-stack">
            <section class="bx-box bx-stack">
                <div class="bx-stack is-close"><h2 class="bx-head">{{ __('bxguard::t.step_title') }}</h2><p class="bx-quiet">{{ __('bxguard::t.step_about') }}</p></div>
                @if ($app) <p class="bx-state is-good">{{ __('bxguard::t.step_app') }}</p> @endif
                @if (! $works) <p class="bx-state is-wait">{{ __('bxguard::t.no_letters') }}</p>
                @elseif ($asks === 'code')
                    <form wire:submit="confirm" class="bx-in bx-stack">
                        <p>{{ __('bxguard::t.code_to') }} <bdi dir="ltr">{{ auth()->user()->email }}</bdi></p>
                        <x-form.input name="code" :label="__('bxguard::t.code')" wire:model="code" inputmode="numeric" autocomplete="one-time-code" dir="ltr" maxlength="20" />
                        <div class="bx-row"><div class="bx-fit"><x-button.primary type="submit" wire:loading.attr="disabled">{{ __('bxguard::t.go_on') }}</x-button.primary></div><button type="button" class="bx-link" wire:click="ask('')">{{ __('bxguard::t.cancel') }}</button></div>
                    </form>
                @elseif ($asks === 'step') @include('bxguard::password')
                @else
                    <form wire:submit="choose" class="bx-stack">
                        <x-form.select name="step" :label="__('bxguard::t.step_when')" wire:model="step">
                            @foreach (['own', 'new', 'always'] as $one) <option value="{{ $one }}">{{ __("bxguard::t.step_$one") }}</option> @endforeach
                        </x-form.select>
                        @error('step') <p role="alert" class="bx-state is-bad">{{ $message }}</p> @enderror
                        @if ($shop !== 'own') <p class="bx-quiet">{{ __("bxguard::t.shop_$shop") }}</p> @endif
                        <div class="bx-fit"><x-button.primary type="submit" wire:loading.attr="disabled">{{ __('bxguard::t.keep') }}</x-button.primary></div>
                    </form>
                @endif
            </section>
            <section class="bx-box bx-stack">
                <div class="bx-stack is-close"><h2 class="bx-head">{{ __('bxguard::t.browsers') }}</h2><p class="bx-quiet">{{ __('bxguard::t.browsers_about') }}</p></div>
                @if ($browsers->isEmpty()) <p class="bx-quiet">{{ __('bxguard::t.browsers_none') }}</p>
                @else
                <ul class="bx-list">
                    @foreach ($browsers as $one)
                        <li class="bx-row is-apart" wire:key="browser-{{ $one->id }}">
                            <div class="bx-stack is-close"><p style="font-weight: 600">{{ $one->name }}</p><p class="bx-quiet"><bdi dir="ltr">{{ $one->ip_address }}</bdi>, <time datetime="{{ $one->last_at?->toIso8601String() }}">{{ $one->last_at?->diffForHumans() }}</time></p></div>
                            @if ($here && $one->print === $here) <span class="bx-state is-good">{{ __('bxguard::t.this_one') }}</span> @else <button type="button" class="bx-link" wire:click="drop({{ $one->id }})" wire:confirm="{{ __('bxguard::t.drop_sure') }}">{{ __('bxguard::t.drop') }}</button> @endif
                        </li>
                    @endforeach
                </ul>
                @endif
            </section>
        </div>
        <div class="bx-stack">
            <section class="bx-box bx-stack">
                <h2 class="bx-head">{{ __('bxguard::t.number_title') }}</h2>
                <p class="bx-quiet">{{ __('bxguard::t.number_about') }}</p>
                @if ($number !== '' && $till > now()->getTimestamp())
                    <p class="bx-in" style="font-size: 1.6rem; font-weight: 700; letter-spacing: .08em; text-align: center; font-variant-numeric: tabular-nums"><bdi dir="ltr">{{ implode(' ', str_split($number, 4)) }}</bdi></p>
                    <p class="bx-quiet">{{ __('bxguard::t.number_until', ['time' => \Illuminate\Support\Carbon::createFromTimestamp($till, config('app.timezone'))->isoFormat('LT')]) }}</p>
                @endif
                @if ($call?->used_at) <p class="bx-quiet">{{ __('bxguard::t.number_used', ['time' => $call->used_at->isoFormat('LLL')]) }}</p> @endif
                @error('number') <p role="alert" class="bx-state is-bad">{{ $message }}</p> @enderror
                <div class="bx-fit"><x-button.secondary type="button" wire:click="showNumber" wire:loading.attr="disabled">{{ __($number === '' ? 'bxguard::t.number_get' : 'bxguard::t.number_new') }}</x-button.secondary></div>
            </section>
            <section class="bx-box bx-stack">
                <h2 class="bx-head">{{ __('bxguard::t.data_title') }}</h2>
                <p class="bx-quiet">{{ __('bxguard::t.data_about') }}</p>
                @if ($asks === 'data') @include('bxguard::password') @else <div class="bx-fit"><x-button.secondary type="button" wire:click="ask('data')">{{ __('bxguard::t.data_get') }}</x-button.secondary></div> @endif
            </section>
            <section class="bx-box bx-stack">
                <h2 class="bx-head">{{ __('bxguard::t.leave_title') }}</h2>
                @if ($wish)
                    <p class="bx-state is-wait">{{ __('bxguard::t.leave_waits', ['day' => $wish->due_at->isoFormat('LL')]) }}</p>
                    @if ($holds) <p class="bx-quiet">{{ __("bxguard::t.$holds") }}</p> @endif
                    <div class="bx-fit"><x-button.primary type="button" wire:click="stay" wire:loading.attr="disabled">{{ __('bxguard::t.stay') }}</x-button.primary></div>
                @else
                    <p class="bx-quiet">{{ __('bxguard::t.leave_about', ['days' => $days]) }}</p>
                    @if ($holds) <p class="bx-state is-wait">{{ __("bxguard::t.$holds") }}</p>
                    @elseif ($asks === 'leave') @include('bxguard::password')
                    @else <div class="bx-fit"><x-button.secondary type="button" wire:click="ask('leave')">{{ __('bxguard::t.leave') }}</x-button.secondary></div> @endif
                @endif
            </section>
        </div>
    </div>
</div>
