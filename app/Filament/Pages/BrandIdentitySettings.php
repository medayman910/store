<?php

namespace App\Filament\Pages;

use App\Models\StoreSetting;
use App\Services\OrderNotificationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Cache;

class BrandIdentitySettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?string $navigationLabel = 'Identité, Logo & Monogramme';

    protected static ?string $title = 'Identité de la Maison, Logo & Monogramme';

    protected static string|\UnitEnum|null $navigationGroup = 'Boutique & Identité';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.brand-identity-settings';

    public ?array $data = [];

    public function mount(): void
    {
        $map = StoreSetting::allAsMap();

        $this->form->fill([
            'brand_name' => $map['brand_name'] ?? 'ADRIN',
            'use_image_logo' => ($map['use_image_logo'] ?? '0') === '1',
            'brand_logo' => $map['brand_logo'] ?? null,
            'brand_logo_dark' => $map['brand_logo_dark'] ?? null,
            'brand_monogram' => $map['brand_monogram'] ?? null,
            'brand_logo_height_desktop' => (int) ($map['brand_logo_height_desktop'] ?? 30),
            'brand_logo_height_mobile' => (int) ($map['brand_logo_height_mobile'] ?? 24),
            'company_legal_name' => $map['company_legal_name'] ?? 'ADRIN ATELIER',
            'company_address' => $map['company_address'] ?? 'Casablanca, Maroc',
            'company_ice' => $map['company_ice'] ?? '',
            'company_rc' => $map['company_rc'] ?? '',
            'telegram_enabled' => ($map['telegram_enabled'] ?? '0') === '1',
            'telegram_bot_token' => $map['telegram_bot_token'] ?? '',
            'telegram_chat_id' => $map['telegram_chat_id'] ?? '',
            'whatsapp_confirm_template_fr' => $map['whatsapp_confirm_template_fr'] ?? OrderNotificationService::DEFAULT_WA_TEMPLATE_FR,
            'whatsapp_confirm_template_ar' => $map['whatsapp_confirm_template_ar'] ?? OrderNotificationService::DEFAULT_WA_TEMPLATE_AR,
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('test_telegram')
                ->label('Tester le Bot Telegram')
                ->icon('heroicon-o-paper-airplane')
                ->color('primary')
                ->action(function (OrderNotificationService $service): void {
                    $result = $service->sendTestTelegram();
                    Notification::make()
                        ->title($result['ok'] ? 'Test Telegram envoyé' : 'Échec du test Telegram')
                        ->body($result['message'])
                        ->status($result['ok'] ? 'success' : 'danger')
                        ->send();
                }),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Logo & Monogramme de la Boutique')
                    ->description('Téléversez votre logo principal et votre monogramme. Les modifications s’appliquent instantanément sur le Header, le Hero et le Footer.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('brand_name')
                            ->label('Nom de marque (texte de secours)')
                            ->required()
                            ->maxLength(60),
                        Toggle::make('use_image_logo')
                            ->label('Afficher le logo image dans le Header')
                            ->helperText('Activez cette option après avoir téléversé un logo image ci-dessous.')
                            ->inline(false),
                        FileUpload::make('brand_logo')
                            ->label('Logo principal (fond clair / Header défilé)')
                            ->image()
                            ->disk('public')
                            ->directory('brand')
                            ->visibility('public')
                            ->imagePreviewHeight('70')
                            ->helperText('PNG ou SVG transparent recommandé.'),
                        FileUpload::make('brand_logo_dark')
                            ->label('Logo blanc / inversé (optionnel, sur Hero & Footer sombre)')
                            ->image()
                            ->disk('public')
                            ->directory('brand')
                            ->visibility('public')
                            ->imagePreviewHeight('70')
                            ->helperText('Si vide, le logo principal est adapté automatiquement.'),
                        FileUpload::make('brand_monogram')
                            ->label('Monogramme de la Maison (Hero & Sceau)')
                            ->image()
                            ->disk('public')
                            ->directory('brand')
                            ->visibility('public')
                            ->imagePreviewHeight('90')
                            ->helperText('Utilisé dans le Hero et comme sceau de marque. Laisser vide pour conserver le monogramme A actuel.')
                            ->columnSpanFull(),
                        TextInput::make('brand_logo_height_desktop')
                            ->label('Hauteur logo Desktop (px)')
                            ->numeric()
                            ->minValue(16)
                            ->maxValue(72)
                            ->default(30),
                        TextInput::make('brand_logo_height_mobile')
                            ->label('Hauteur logo Mobile (px)')
                            ->numeric()
                            ->minValue(16)
                            ->maxValue(56)
                            ->default(24),
                    ]),

                Section::make('Identité Légale & Documents (Factures / Bons de livraison)')
                    ->description('Ces informations apparaîtront sur vos factures, bons de préparation et étiquettes d’expédition.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('company_legal_name')
                            ->label('Raison sociale / Atelier')
                            ->maxLength(120),
                        TextInput::make('company_address')
                            ->label('Adresse / Ville')
                            ->maxLength(180),
                        TextInput::make('company_ice')
                            ->label('ICE (optionnel)')
                            ->maxLength(60),
                        TextInput::make('company_rc')
                            ->label('RC / Identifiant fiscal (optionnel)')
                            ->maxLength(60),
                    ]),

                Section::make('Notifications Bot Telegram & Boutons WhatsApp intégrés')
                    ->description('Recevez chaque nouvelle commande instantanément sur Telegram avec les boutons directs WhatsApp (FR & AR), Fiche commande et Facture A4.')
                    ->columns(2)
                    ->schema([
                        Toggle::make('telegram_enabled')
                            ->label('Activer les notifications Telegram')
                            ->inline(false)
                            ->columnSpanFull(),
                        TextInput::make('telegram_bot_token')
                            ->label('Telegram Bot Token (depuis @BotFather)')
                            ->placeholder('123456789:AAHxxxxxxxxxxxxxxxxxxxx')
                            ->password()
                            ->revealable(),
                        TextInput::make('telegram_chat_id')
                            ->label('Telegram Chat ID (personnel ou groupe)')
                            ->placeholder('Ex : 123456789 ou -100xxxxxxxxxx'),
                        Textarea::make('whatsapp_confirm_template_fr')
                            ->label('Modèle message WhatsApp (Français)')
                            ->rows(2)
                            ->helperText('Variables disponibles : {name}, {ref}, {items}, {total}, {city}, {address}')
                            ->columnSpanFull(),
                        Textarea::make('whatsapp_confirm_template_ar')
                            ->label('Modèle message WhatsApp (Arabe)')
                            ->rows(2)
                            ->helperText('المتغيرات المتاحة: {name}, {ref}, {items}, {total}, {city}, {address}')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        $pairs = [
            'brand_name' => (string) ($state['brand_name'] ?? 'ADRIN'),
            'use_image_logo' => ! empty($state['use_image_logo']) ? '1' : '0',
            'brand_logo' => (string) ($state['brand_logo'] ?? ''),
            'brand_logo_dark' => (string) ($state['brand_logo_dark'] ?? ''),
            'brand_monogram' => (string) ($state['brand_monogram'] ?? ''),
            'brand_logo_height_desktop' => (string) ((int) ($state['brand_logo_height_desktop'] ?? 30)),
            'brand_logo_height_mobile' => (string) ((int) ($state['brand_logo_height_mobile'] ?? 24)),
            'company_legal_name' => (string) ($state['company_legal_name'] ?? ''),
            'company_address' => (string) ($state['company_address'] ?? ''),
            'company_ice' => (string) ($state['company_ice'] ?? ''),
            'company_rc' => (string) ($state['company_rc'] ?? ''),
            'telegram_enabled' => ! empty($state['telegram_enabled']) ? '1' : '0',
            'telegram_bot_token' => trim((string) ($state['telegram_bot_token'] ?? '')),
            'telegram_chat_id' => trim((string) ($state['telegram_chat_id'] ?? '')),
            'whatsapp_confirm_template_fr' => trim((string) ($state['whatsapp_confirm_template_fr'] ?? '')),
            'whatsapp_confirm_template_ar' => trim((string) ($state['whatsapp_confirm_template_ar'] ?? '')),
        ];

        foreach ($pairs as $key => $val) {
            $group = str_starts_with($key, 'telegram_') || str_starts_with($key, 'whatsapp_confirm_')
                ? 'notifications'
                : 'general';
            StoreSetting::updateOrCreate(
                ['key' => $key],
                ['value' => $val, 'group' => $group]
            );
        }

        Cache::forget('adrin_store_settings');

        Notification::make()
            ->title('Identité & Logo enregistrés')
            ->body('Le logo, le monogramme et les informations société sont immédiatement actifs sur la boutique.')
            ->success()
            ->send();
    }
}
