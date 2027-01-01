<?php

namespace Paymenter\Extensions\Others\BloxentGuard\Admin\Resources;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentGuard\Data;
use Paymenter\Extensions\Others\BloxentGuard\Models\Wish;

class WishResource extends Resource
{
    public const array STATES = ['waiting' => 'Waits', 'done' => 'Deleted', 'taken_back' => 'Taken back'];

    public const array HOLDS = ['has_services' => 'Still has services', 'has_bills' => 'Still has open bills', 'team' => 'Is part of your team'];

    protected static ?string $model = Wish::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-user-unfollow-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Guard';

    protected static ?string $modelLabel = 'wish to be deleted';

    protected static ?string $pluralModelLabel = 'wishes to be deleted';

    protected static ?string $slug = 'bloxent-guard-wishes';

    protected static ?int $navigationSort = 3;

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->modifyQueryUsing(fn ($query) => $query->with('user'))->emptyStateHeading('Nobody wants to be deleted')
            ->columns([
                TextColumn::make('user.email')->label('Who')->description(fn (Wish $record): ?string => $record->state === 'waiting' ? (self::HOLDS[$record->note] ?? null) : null),
                TextColumn::make('state')->label('State')->formatStateUsing(fn (string $state): string => self::STATES[$state] ?? $state),
                TextColumn::make('due_at')->label('Day')->date()->sortable(),
                TextColumn::make('kind')->label('Why')->formatStateUsing(fn (string $state): string => $state === 'empty' ? 'Nobody used it' : 'They asked for it'),
                TextColumn::make('created_at')->label('Since')->since(),
            ])
            ->filters([SelectFilter::make('state')->label('State')->options(self::STATES)])
            ->recordActions([
                Action::make('now')->label('Delete now')->color('danger')->authorize('update')->visible(fn (Wish $record): bool => $record->state === 'waiting')->requiresConfirmation()->modalDescription('Name, address, messages and everything else about this person is deleted now. Bills stay. This cannot be undone.')
                    ->action(function (Wish $record): void {
                        Data::forget($record)
                            ? Notification::make()->success()->title('Deleted')->send()
                            : Notification::make()->warning()->title('Not possible yet')->body(self::HOLDS[$record->fresh()->note] ?? null)->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => WishResource\Pages\ManageWishes::route('/')];
    }
}
