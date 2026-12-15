<?php

namespace App\Filament\Resources\BlacklistedEntries;

use App\Filament\Resources\BlacklistedEntries\Pages\ManageBlacklistedEntries;
use App\Models\BlacklistedEntry;
use App\Services\OrderAntiFakeService;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class BlacklistedEntryResource extends Resource
{
    protected static ?string $model = BlacklistedEntry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    protected static ?string $navigationLabel = 'Liste Noire (Anti-Fake)';

    protected static ?string $modelLabel = 'Entrée bloquée';

    protected static ?string $pluralModelLabel = 'Liste Noire (Anti-Fake)';

    protected static string|UnitEnum|null $navigationGroup = 'Commerce & COD';

    protected static ?int $navigationSort = 6;

    public static function getNavigationBadge(): ?string
    {
        $count = BlacklistedEntry::where('is_active', true)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('type')
                ->label('Type de blocage')
                ->options(BlacklistedEntry::TYPES)
                ->default('phone')
                ->required(),
            TextInput::make('value')
                ->label('Numéro de téléphone ou IP')
                ->placeholder('Ex : 0612345678 ou 196.200.x.x')
                ->required()
                ->dehydrateStateUsing(function ($state, $get): string {
                    $raw = trim((string) $state);
                    if (($get('type') ?? 'phone') === 'phone') {
                        return app(OrderAntiFakeService::class)->normalizePhone($raw) ?: $raw;
                    }

                    return $raw;
                }),
            TextInput::make('reason')
                ->label('Motif (ex : 2 retours, faux numéro, spam)')
                ->maxLength(255)
                ->columnSpanFull(),
            Toggle::make('is_active')
                ->label('Blocage actif')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => BlacklistedEntry::TYPES[$state] ?? $state)
                    ->color(fn (string $state) => $state === 'phone' ? 'danger' : 'warning'),
                TextColumn::make('value')
                    ->label('Téléphone / IP')
                    ->searchable()
                    ->copyable()
                    ->weight('bold'),
                TextColumn::make('reason')
                    ->label('Motif')
                    ->limit(45)
                    ->wrap(),
                TextColumn::make('blocked_attempts')
                    ->label('Tentatives bloquées')
                    ->badge()
                    ->color(fn (int $state) => $state > 0 ? 'danger' : 'gray')
                    ->sortable(),
                TextColumn::make('last_blocked_at')
                    ->label('Dernier blocage')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—'),
                ToggleColumn::make('is_active')->label('Actif'),
            ])
            ->filters([
                SelectFilter::make('type')->label('Type')->options(BlacklistedEntry::TYPES),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageBlacklistedEntries::route('/'),
        ];
    }
}
