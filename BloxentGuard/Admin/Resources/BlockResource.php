<?php

namespace Paymenter\Extensions\Others\BloxentGuard\Admin\Resources;

use App\Models\User;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;
use Paymenter\Extensions\Others\BloxentGuard\Models\Block;
use Paymenter\Extensions\Others\BloxentGuard\Refused;
use Paymenter\Extensions\Others\BloxentGuard\Watch;

class BlockResource extends Resource
{
    protected static ?string $model = Block::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-prohibited-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Guard';

    protected static ?string $slug = 'bloxent-guard-blocks';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Select::make('kind')->label('Who')->options(Block::KINDS)->default('person')->required()->live(),
            TextInput::make('value')->label('Which')->validationAttribute('value')->required()->maxLength(190)
                ->placeholder(fn (Get $get): string => ['person' => 'someone@example.com', 'mail' => 'someone@example.com or example.com', 'network' => '203.0.113.7 or 203.0.113.0/24', 'country' => 'DE'][$get('kind')] ?? '')
                ->helperText(fn (Get $get): ?string => $get('kind') === 'country' ? 'Works when a service tells us about addresses, see the settings of the extension.' : ($get('kind') === 'person' ? 'They are signed out at once. Their servers and bills stay as they are.' : null))
                ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                    if ($why = Block::wrong((string) $get('kind'), self::tidy((string) $get('kind'), (string) $value))) {
                        $fail($why);
                    }
                }),
            TextInput::make('note')->label('Why, for your team')->maxLength(190),
            DateTimePicker::make('until')->label('Until')->minDate(now())->placeholder('For ever'),
        ]);
    }

    private static function tidy(string $kind, string $value): string
    {
        $value = trim($value);

        return $kind === 'country' ? strtoupper($value) : strtolower($value);
    }

    public static function keep(array $data): Block
    {
        $value = self::tidy($data['kind'], $data['value']);
        if ($data['kind'] !== 'person') {
            return Block::updateOrCreate(['kind' => $data['kind'], 'value' => $value], ['note' => $data['note'] ?? null, 'until' => $data['until'] ?? null]);
        }
        try {
            return Watch::block(User::where('email', $value)->firstOrFail(), auth()->user(), $data['note'] ?? null, $data['until'] ?? null);
        } catch (Refused) {
            throw ValidationException::withMessages(['mountedActions.0.data.value' => 'Somebody of your team cannot be blocked. Take the role away first.']);
        }
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->emptyStateHeading('Nobody is blocked')
            ->columns([
                TextColumn::make('value')->label('Which')->searchable()->description(fn (Block $record): string => Block::KINDS[$record->kind] ?? $record->kind),
                TextColumn::make('note')->label('Why')->wrap()->placeholder('Nothing written'),
                TextColumn::make('until')->label('Until')->dateTime()->placeholder('For ever'),
                TextColumn::make('created_at')->label('Since')->since()->sortable(),
            ])
            ->filters([SelectFilter::make('kind')->label('Who')->options(Block::KINDS)])
            ->recordActions([DeleteAction::make()->label('Unblock')->modalHeading('Unblock')->modalSubmitActionLabel('Unblock')]);
    }

    public static function getPages(): array
    {
        return ['index' => BlockResource\Pages\ManageBlocks::route('/')];
    }
}
