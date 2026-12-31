<div class="bx bx-page">
    @include('bxguard::kit')
    <form wire:submit="enter" class="bx-box bx-stack" style="width: 100%; max-width: 27rem; margin: 2rem auto">
        <h1 class="bx-title" style="font-size: 1.5rem">{{ __('bxguard::t.second_title') }}</h1>
        <p>{{ __($sent ? 'bxguard::t.second_sent' : 'bxguard::t.second_not_sent') }} @if ($sent) <bdi dir="ltr" style="font-weight: 600">{{ $mail }}</bdi> @endif</p>
        <x-form.input name="code" :label="__('bxguard::t.code')" wire:model="code" inputmode="numeric" autocomplete="one-time-code" dir="ltr" maxlength="20" autofocus />
        <x-button.primary type="submit" wire:loading.attr="disabled">{{ __('bxguard::t.go_on') }}</x-button.primary>
        <div class="bx-row is-apart" style="font-size: .9rem">
            <button type="button" class="bx-link" wire:click="again" wire:loading.attr="disabled">{{ __('bxguard::t.again') }}</button>
            <button type="button" class="bx-link" wire:click="other">{{ __('bxguard::t.other') }}</button>
        </div>
    </form>
</div>
