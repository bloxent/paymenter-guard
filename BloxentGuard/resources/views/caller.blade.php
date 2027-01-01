<x-filament-panels::page>
    <x-filament::section>
        <form wire:submit="look" style="display: grid; gap: 1rem; max-width: 34rem">
            <p class="text-sm text-gray-600 dark:text-gray-400">Ask for the number for support. It stands on their page under "{{ __('bxguard::t.safety') }}", and only they can see it.</p>
            <label style="display: grid; gap: .4rem"><span class="text-sm font-medium">Number</span>
                <x-filament::input.wrapper :valid="! $errors->has('number')"><x-filament::input type="text" inputmode="numeric" autocomplete="off" maxlength="30" dir="ltr" placeholder="1234 5678" wire:model="number" required autofocus /></x-filament::input.wrapper>
            </label>
            @error('number') <p role="alert" class="text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p> @enderror
            <div><x-filament::button type="submit" wire:loading.attr="disabled">Look</x-filament::button></div>
        </form>
    </x-filament::section>
    @if ($who)
        <x-filament::section>
            <x-slot name="heading">{{ $who['name'] ?: $who['mail'] }}</x-slot>
            <x-slot name="description">The account is theirs. They see that you looked.</x-slot>
            <dl style="display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(min(100%, 12rem), 1fr))">
                @foreach (['E-mail' => $who['mail'], 'Customer since' => $who['since'], 'Services that run' => $who['services']] as $key => $value) <div><dt class="text-sm text-gray-600 dark:text-gray-400">{{ $key }}</dt><dd class="font-medium" style="overflow-wrap: anywhere">{{ $value }}</dd></div> @endforeach
            </dl>
            @if ($who['blocked']) <p class="text-sm text-danger-600 dark:text-danger-400" style="margin-top: 1rem">This person is blocked.</p> @endif
            @if ($who['url']) <div style="margin-top: 1rem"><x-filament::button tag="a" color="gray" :href="$who['url']">Open the account</x-filament::button></div> @endif
        </x-filament::section>
    @endif
</x-filament-panels::page>
