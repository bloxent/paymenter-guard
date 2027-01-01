<?php

namespace Paymenter\Extensions\Others\BloxentGuard\Admin\Pages;

use App\Admin\Resources\UserResource;
use App\Models\Service;
use Filament\Pages\Page;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Paymenter\Extensions\Others\BloxentGuard\Models\Block;
use Paymenter\Extensions\Others\BloxentGuard\Models\Number;

/** Somebody calls or writes in a chat and says who they are. Their number says whether it is true. */
class Caller extends Page
{
    protected string $view = 'bxguard::caller';

    protected static string|\BackedEnum|null $navigationIcon = 'ri-customer-service-2-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Guard';

    protected static ?string $title = 'Who is calling?';

    protected static ?string $slug = 'bloxent-guard-caller';

    protected static ?int $navigationSort = 4;

    public string $number = '';

    /** @var ?array<string, mixed> */
    #[Locked]
    public ?array $who = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('admin.bxguard.view');
    }

    public function look(): void
    {
        $this->resetErrorBag();
        $this->who = null;
        // Nobody tries all numbers, not even from inside.
        if (! RateLimiter::attempt('bxguard:caller:'.auth()->id(), 20, fn (): bool => true, 600)) {
            $this->addError('number', 'Too many tries. Wait a few minutes.');

            return;
        }
        $one = Number::whose(mb_substr($this->number, 0, 30), auth()->user());
        if (! $one?->user) {
            $this->addError('number', 'Nobody has this number now. It is good for '.Number::MINUTES.' minutes: ask for a new one.');

            return;
        }
        $user = $one->user;
        $this->number = '';
        $this->who = ['name' => $user->name, 'mail' => $user->email, 'since' => $user->created_at?->isoFormat('LL'), 'services' => Service::where('user_id', $user->id)->where('status', Service::STATUS_ACTIVE)->count(),
            'blocked' => Block::for($user, null, null) !== null, 'url' => auth()->user()->can('view', $user) ? UserResource::getUrl('edit', ['record' => $user]) : null];
    }
}
