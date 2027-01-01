<?php

namespace Paymenter\Extensions\Others\BloxentGuard\Admin\Resources;

use App\Admin\Resources\UserResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentGuard\Models\Finding;
use Paymenter\Extensions\Others\BloxentGuard\Score;
use Paymenter\Extensions\Others\BloxentGuard\Watch;

class FindingResource extends Resource
{
    public const array REASONS = [
        'blocked_friend' => 'Same browser or mailbox as somebody blocked', 'vpn' => 'VPN or proxy', 'throwaway' => 'E-mail address that lives for minutes', 'same_mailbox' => 'Another account with the same mailbox',
        'same_browser' => 'Two or more other accounts in this browser', 'same_network' => 'Three or more other accounts from this address', 'country' => 'Orders from another country than written', 'failed' => 'Three payments failed today', 'fresh' => 'Account less than an hour old', 'sum' => 'A large order', 'product' => 'A product you want to see first', 'first' => 'The first order',
    ];

    public const array STATES = ['open' => 'Open', 'allowed' => 'Allowed', 'blocked' => 'Blocked'];

    protected static ?string $model = Finding::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-search-eye-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Guard';

    protected static ?string $modelLabel = 'strange order';

    protected static ?string $slug = 'bloxent-guard-findings';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        return (string) (Finding::where(['state' => 'open', 'is_stopped' => true])->count() ?: '') ?: null;
    }

    public static function table(Table $table): Table
    {
        $open = fn (Finding $record): bool => $record->state === 'open';

        return $table->defaultSort('updated_at', 'desc')->modifyQueryUsing(fn ($query) => $query->with('user'))->emptyStateHeading('Nothing looked strange')
            ->columns([
                TextColumn::make('user.email')->label('Who')->searchable()->url(fn (Finding $record): ?string => $record->user && auth()->user()->can('view', $record->user) ? UserResource::getUrl('edit', ['record' => $record->user]) : null)
                    ->description(fn (Finding $record): string => $record->is_stopped ? 'Waits for you' : 'Went through, only written down'),
                TextColumn::make('points')->label('Points')->numeric()->sortable(),
                TextColumn::make('why')->label('Why')->state(fn (Finding $record): array => array_map(fn (string $key, int $points): string => (self::REASONS[$key] ?? $key).($points ? " ($points)" : ''), array_keys($record->reasons), $record->reasons))->listWithLineBreaks()->wrap()->extraAttributes(['style' => 'min-width: 15rem']),
                TextColumn::make('state')->label('State')->formatStateUsing(fn (string $state): string => self::STATES[$state] ?? $state),
                TextColumn::make('updated_at')->label('Last')->since()->sortable(),
            ])
            ->filters([SelectFilter::make('state')->label('State')->options(self::STATES)->default('open')])
            ->recordActions([
                ActionGroup::make([
                    Action::make('others')->label('Other accounts')->modalSubmitAction(false)->modalCancelActionLabel('Close')->modalHeading('Accounts that may be the same person')
                        ->modalContent(fn (Finding $record) => view('bxguard::others', ['others' => $record->user ? User::whereKey(Score::others($record->user))->withCount('services')->get() : collect()])),
                    Action::make('once')->label('Allow this once')->color('success')->authorize('update')->visible(fn (Finding $record): bool => $open($record) && $record->is_stopped)->requiresConfirmation()->modalDescription('The next order of this person goes through, and they get a letter. After it they are looked at like everybody.')
                        ->action(fn (Finding $record) => Watch::allow($record, auth()->user(), true)),
                    Action::make('allow')->label('Allow for good')->color('success')->authorize('update')->visible($open)->requiresConfirmation()->modalDescription('This person can order and is not looked at again. If they had to wait, they get a letter.')
                        ->action(fn (Finding $record) => Watch::allow($record, auth()->user())),
                    Action::make('block')->label('Block')->color('danger')->authorize('update')->visible(fn (Finding $record): bool => $open($record) && $record->user && ! $record->user->role_id)->schema([TextInput::make('note')->label('Why, for your team')->maxLength(190)])->modalDescription('They are signed out and cannot come in. Their servers and bills stay as they are.')
                        ->action(fn (Finding $record, array $data) => Watch::block($record->user, auth()->user(), $data['note'] ?? null)),
                ])->label('Decide')->button()->color('gray'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => FindingResource\Pages\ManageFindings::route('/')];
    }
}
