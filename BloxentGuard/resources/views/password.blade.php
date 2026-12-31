<form wire:submit="sure" class="bx-in bx-stack">
    <x-form.input name="password" type="password" :label="__('bxguard::t.password')" wire:model="password" autocomplete="current-password" />
    <div class="bx-row"><div class="bx-fit"><x-button.primary type="submit" wire:loading.attr="disabled">{{ __('bxguard::t.do_'.$asks) }}</x-button.primary></div><button type="button" class="bx-link" wire:click="ask('')">{{ __('bxguard::t.cancel') }}</button></div>
</form>
