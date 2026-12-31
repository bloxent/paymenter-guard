<div class="bx bx-page">
    @include('bxguard::kit')
    <div class="bx-box bx-stack" style="width: 100%; max-width: 27rem; margin: 2rem auto">
        <h1 class="bx-title" style="font-size: 1.5rem">{{ __('bxguard::t.link_title') }}</h1>
        @if ($sent) <p role="status">{{ __('bxguard::t.link_sent') }}</p>
        @else
            <form wire:submit="send" class="bx-stack" id="bxguard-link">
                <p>{{ __('bxguard::t.link_about') }}</p>
                <x-form.input name="email" type="email" :label="__('general.input.email')" wire:model="email" autocomplete="email" required hideRequiredIndicator />
                <x-captcha :form="'bxguard-link'" />
                <x-button.primary type="submit" wire:loading.attr="disabled">{{ __('bxguard::t.link_send') }}</x-button.primary>
            </form>
        @endif
        <a class="bx-link bx-fit" style="font-size: .9rem" href="{{ route('login') }}" wire:navigate>{{ __('bxguard::t.with_password') }}</a>
    </div>
</div>
