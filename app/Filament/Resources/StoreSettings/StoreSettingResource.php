<?php

namespace App\Filament\Resources\StoreSettings;

use App\Filament\Resources\StoreSettings\Pages\ManageStoreSettings;
use App\Models\StoreSetting;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Cache;

class StoreSettingResource extends Resource
{
    protected static ?string $model = StoreSetting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Paramètres, Pixels & SEO';

    protected static string|\UnitEnum|null $navigationGroup = 'Boutique & Pixels';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('key')->label('Clé paramètre')->disabled(),
            Select::make('group')->label('Catégorie')->options([
                'general' => 'Général',
                'pixels' => 'Meta & TikTok Pixels',
                'notifications' => 'Notifications & Telegram',
                'seo' => 'SEO & Open Graph',
                'policies' => 'Politiques & Livraison',
            ])->disabled(),
            Textarea::make('value')
                ->label('Valeur (0/1 pour activer un Pixel ou Telegram, ou ID Pixel / Token)')
                ->rows(3)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('group')
            ->columns([
                TextColumn::make('group')->label('Groupe')->badge()->sortable(),
                TextColumn::make('key')->label('Paramètre')->searchable()->weight('bold'),
                TextColumn::make('value')->label('Valeur')->limit(55),
            ])
            ->filters([
                SelectFilter::make('group')->label('Catégorie')->options([
                    'general' => 'Général',
                    'pixels' => 'Meta & TikTok Pixels',
                    'notifications' => 'Notifications & Telegram',
                    'seo' => 'SEO',
                    'policies' => 'Politiques',
                ]),
            ])
            ->recordActions([
                EditAction::make()->after(fn () => Cache::forget('adrin_store_settings')),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageStoreSettings::route('/')];
    }
}
