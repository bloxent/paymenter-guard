<?php

namespace Paymenter\Extensions\Others\BloxentGuard;

use App\Actions\Auth\Login;
use App\Attributes\ExtensionMeta;
use App\Classes\Extension\Extension;
use App\Events\Order\Creating as OrderCreating;
use App\Events\User\Creating as UserCreating;
use App\Events\User\Updated as UserUpdated;
use App\Helpers\ExtensionHelper;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;
use Paymenter\Extensions\Others\BloxentGuard\Livewire\Link;
use Paymenter\Extensions\Others\BloxentGuard\Livewire\Safety;
use Paymenter\Extensions\Others\BloxentGuard\Livewire\Second;
use Paymenter\Extensions\Others\BloxentGuard\Models\Block;
use Paymenter\Extensions\Others\BloxentGuard\Models\Browser;
use Paymenter\Extensions\Others\BloxentGuard\Models\Finding;
use Paymenter\Extensions\Others\BloxentGuard\Models\Number;
use Paymenter\Extensions\Others\BloxentGuard\Models\Wish;

#[ExtensionMeta(
    name: 'Guard',
    description: 'A second step by letter, signing in by a link, blocks, orders that look wrong, and the data of your customers in their own hands.',
    version: '1.1.0',
    author: 'Bloxent by Zrzur',
    url: 'https://github.com/bloxent/paymenter-guard',
    icon: 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAxMjggMTI4IiBmaWxsPSJub25lIj48cGF0aCBkPSJNNjQgMTRMMTA4IDI4VjYyQzEwOCA5MCA4OCAxMDYgNjQgMTE2QzQwIDEwNiAyMCA5MCAyMCA2MlYyOFoiIGZpbGw9IiM4RTg3RTAiIHN0cm9rZT0iIzhFODdFMCIgc3Ryb2tlLXdpZHRoPSI1IiBzdHJva2UtbGluZWpvaW49InJvdW5kIi8+PHBhdGggZD0iTTY0IDE0TDEwOCAyOFY2MkMxMDggOTAgODggMTA2IDY0IDExNloiIGZpbGw9IiM1NzUxOTkiIHN0cm9rZT0iIzU3NTE5OSIgc3Ryb2tlLXdpZHRoPSI1IiBzdHJva2UtbGluZWpvaW49InJvdW5kIi8+PGNpcmNsZSBjeD0iNjQiIGN5PSI1NSIgcj0iMTMiIGZpbGw9IiNGMkFCNjIiLz48cGF0aCBkPSJNNTkgNjBINjlMNzMgODVINTVaIiBmaWxsPSIjRjJBQjYyIiBzdHJva2U9IiNGMkFCNjIiIHN0cm9rZS13aWR0aD0iNSIgc3Ryb2tlLWxpbmVqb2luPSJyb3VuZCIvPjwvc3ZnPg==',
)]
class BloxentGuard extends Extension
{
    private const string PATH = 'extensions/Others/BloxentGuard/database/migrations';

    public function getConfig($values = []): array
    {
        $rules = ['own' => 'Whoever wants it turns it on', 'new' => 'With every new browser', 'always' => 'Every time'];

        return [
            ['name' => 'team', 'type' => 'select', 'label' => 'A code by letter for your team', 'options' => $rules, 'default' => 'own', 'required' => true, 'description' => 'Send yourself a letter first: without letters nobody comes in. If it happens, "php artisan bxguard:open you@example.com" on the server gives you a link. Whoever uses a passkey or an app for codes is not asked again.'],
            ['name' => 'people', 'type' => 'select', 'label' => 'A code by letter for customers', 'options' => $rules, 'default' => 'own', 'required' => true],
            ['name' => 'days', 'type' => 'number', 'label' => 'A browser stays known for (days)', 'default' => 60, 'min_value' => 1, 'max_value' => 365, 'required' => true],
            ['name' => 'link', 'type' => 'checkbox', 'label' => 'Signing in by a link in a letter', 'default' => false, 'required' => false],
            ['name' => 'service', 'type' => 'select', 'label' => 'Who tells us about an address', 'options' => ['none' => 'Nobody', 'proxycheck' => 'proxycheck.io'], 'default' => 'none', 'required' => true, 'description' => 'Tells VPN, proxies and countries. The IP addresses of your visitors then go to this company: write it into your privacy policy. If it does not answer, nobody is refused.'],
            ['name' => 'key', 'type' => 'password', 'label' => 'Your key there', 'encrypted' => true, 'required' => false],
            ['name' => 'vpn', 'type' => 'select', 'label' => 'A new account through a VPN', 'options' => ['points' => 'Counts as a sign', 'refuse' => 'Is refused'], 'default' => 'points', 'required' => true, 'description' => 'Many honest people use a VPN.'],
            ['name' => 'throwaway', 'type' => 'checkbox', 'label' => 'Refuse e-mail addresses that live for minutes', 'default' => false, 'required' => false],
            ['name' => 'note', 'type' => 'number', 'label' => 'Write an order down from (points)', 'default' => 30, 'min_value' => 0, 'max_value' => 100, 'required' => true, 'description' => 'Every sign has points, 100 at most. 0: never.'],
            ['name' => 'stop', 'type' => 'number', 'label' => 'Let an order wait for you from (points)', 'default' => 70, 'min_value' => 0, 'max_value' => 100, 'required' => true, 'description' => 'The customer pays nothing yet, and hears from you when you allow it. 0: never.'],
            ['name' => 'sum', 'type' => 'number', 'label' => 'Let an order wait for you from (sum)', 'default' => 0, 'min_value' => 0, 'step' => '0.01', 'required' => false, 'description' => 'What is in the cart, in the money of the order. 0: never. People you allowed are not asked again.'],
            ['name' => 'products', 'type' => 'select', 'label' => 'Orders with these products wait for you', 'multiple' => true, 'database_type' => 'array', 'options' => Product::orderBy('name')->pluck('name', 'id')->all(), 'required' => false],
            ['name' => 'first', 'type' => 'checkbox', 'label' => 'The first order of everybody waits for you', 'default' => false, 'required' => false],
            ['name' => 'empty', 'type' => 'number', 'label' => 'Delete accounts nobody used after (months)', 'default' => 0, 'min_value' => 0, 'max_value' => 120, 'required' => false, 'description' => 'Only those without any order, bill, ticket, credit or anything else, and without a visit for so long. They get a letter and have 14 days to come back. 0: never, and at least 3.'],
            ['name' => 'leave', 'type' => 'number', 'label' => 'Days between "delete my account" and the end', 'default' => 14, 'min_value' => 1, 'max_value' => 30, 'required' => true, 'description' => 'Until then they can change their mind. Bills stay, as the law wants it.'],
        ];
    }

    public function boot(): void
    {
        View::addNamespace('bxguard', __DIR__.'/resources/views');
        Lang::addNamespace('bxguard', __DIR__.'/lang');
        foreach (['second' => Second::class, 'link' => Link::class, 'safety' => Safety::class] as $name => $one) {
            Livewire::component("bxguard.$name", $one);
        }
        foreach ([Block::class, Finding::class, Wish::class] as $one) {
            Gate::policy($one, GuardPolicy::class);
        }
        Event::listen('permissions', fn (): array => ['admin.bxguard.view' => 'View blocks, strange orders and wishes to be deleted', 'admin.bxguard.update' => 'Block and allow people, delete accounts']);

        $of = fn (string $name, array $may, string $else): string => in_array($now = (string) $this->config($name), $may, true) ? $now : $else;
        $rules = ['own', 'new', 'always'];
        Step::$settings = ['people' => $of('people', $rules, 'own'), 'team' => $of('team', $rules, 'own'), 'link' => (bool) $this->config('link')];
        Browsers::$days = min(365, max(1, (int) ($this->config('days') ?: 60)));
        Address::$settings = ['service' => $of('service', ['none', 'proxycheck'], 'none'), 'key' => trim((string) $this->config('key'))];
        Watch::$settings = ['vpn' => $of('vpn', ['points', 'refuse'], 'points'), 'throwaway' => (bool) $this->config('throwaway'), 'note' => (int) ($this->config('note') ?? 30), 'stop' => (int) ($this->config('stop') ?? 70), 'sum' => (float) $this->config('sum'),
            'products' => array_map(intval(...), is_array($want = $this->config('products')) ? $want : (json_decode((string) $want, true) ?: [])), 'first' => (bool) $this->config('first')];
        $months = (int) $this->config('empty');
        Clean::$months = $months > 0 ? max(3, $months) : 0;
        Data::$days = min(30, max(1, (int) ($this->config('leave') ?: 14)));

        app()->bind(Login::class, Door::class);
        Route::pushMiddlewareToGroup('web', Lead::class);
        Route::middleware(['web', 'guest'])->group(function (): void {
            Route::get('/login/code', Second::class)->name('bxguard.second');
            if (Step::$settings['link'] && Step::works()) {
                Route::get('/login/link', Link::class)->name('bxguard.ask');
            }
            Route::get('/login/link/{token}', [Entry::class, 'ask'])->name('bxguard.link')->where('token', '[A-Za-z0-9]{48}');
            Route::post('/login/link/{token}', [Entry::class, 'enter'])->name('bxguard.enter')->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:20,1,bxguard-enter');
        });
        Route::middleware(['web', 'auth'])->group(function (): void {
            Route::get('/account/guard', Safety::class)->name('bxguard.safety');
            Route::get('/account/guard/data', [Entry::class, 'data'])->name('bxguard.data');
        });
        Event::listen('navigation.account', fn (): array => ['name' => __('bxguard::t.safety'), 'url' => route('bxguard.safety'), 'icon' => 'ri-shield-check', 'params' => [], 'priority' => 25]);
        Event::listen('auth.login', fn (): ?array => Route::has('bxguard.ask') ? ['view' => view('bxguard::by-link')] : null);

        Event::listen(UserCreating::class, fn (UserCreating $event) => Watch::joins($event->user));
        Event::listen(OrderCreating::class, fn (OrderCreating $event) => Watch::orders($event->order));
        Event::listen(UserUpdated::class, fn (UserUpdated $event) => $event->user->wasChanged(['password', 'email']) ? Browsers::forget($event->user) : null);

        if (app()->runningInConsole()) {
            Schedule::call(fn () => Data::run())->name('bxguard-forget')->dailyAt('03:20')->withoutOverlapping(60)->onOneServer();
            Schedule::call(fn () => Clean::run())->name('bxguard-empty')->dailyAt('10:20')->withoutOverlapping(60)->onOneServer();
            Schedule::call(fn () => self::tidy())->name('bxguard-tidy')->dailyAt('03:40')->withoutOverlapping(60)->onOneServer();
            Artisan::command('bxguard:open {email}', function (string $email): int {
                $user = User::where('email', $email)->first();
                if (! $user) {
                    $this->error('Nobody has this address.');

                    return 1;
                }
                $this->line(Step::link($user));
                $this->info('It signs this person in, once, for fifteen minutes. Show it to nobody.');

                return 0;
            })->purpose('A link that signs somebody in when letters do not arrive');
        }
    }

    /** What nobody needs any more is not kept. */
    public static function tidy(): void
    {
        Browser::where('last_at', '<', now()->subDays(400))->delete();
        Finding::where('updated_at', '<', now()->subYear())->delete();
        Block::where('until', '<', now()->subDays(30))->delete();
        Number::where('dies_at', '<', now()->subDays(30))->delete();
    }

    public function installed(): void
    {
        ExtensionHelper::runMigrations(self::PATH);
    }

    public function upgraded($old = null): void
    {
        ExtensionHelper::runMigrations(self::PATH);
    }

    public function uninstalled(): void
    {
        ExtensionHelper::rollbackMigrations(self::PATH);
    }
}
