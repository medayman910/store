<?php

namespace App\Filament\Pages;

use App\Models\AutomationLog;
use App\Models\StoreSetting;
use App\Services\MetaConversionsService;
use App\Services\StoreAutomationService;
use App\Services\StoreCacheService;
use App\Services\WhatsAppCloudService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Crypt;
use UnitEnum;

class AutomationCenter extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBolt;

    protected static string|UnitEnum|null $navigationGroup = 'Commerce & COD';

    protected static ?string $navigationLabel = 'Automatisation & WhatsApp';

    protected static ?string $title = 'Centre d’Automatisation & WhatsApp Cloud API';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.automation-center';

    public ?array $data = [];

    public function mount(WhatsAppCloudService $wa): void
    {
        $this->form->fill([
            'wa_cloud_enabled' => StoreSetting::getValue('wa_cloud_enabled', '0') === '1',
            'wa_cloud_phone_number_id' => StoreSetting::getValue('wa_cloud_phone_number_id', ''),
            'wa_cloud_access_token' => '',
            'wa_cloud_api_version' => StoreSetting::getValue('wa_cloud_api_version', 'v25.0'),
            'wa_cloud_confirm_template' => StoreSetting::getValue('wa_cloud_confirm_template', 'hello_world'),
            'wa_cloud_confirm_lang' => StoreSetting::getValue('wa_cloud_confirm_lang', 'en_US'),
            'wa_cloud_review_template' => StoreSetting::getValue('wa_cloud_review_template', ''),
            'wa_cloud_verify_token' => $wa->getVerifyToken(),
            'wa_test_phone' => StoreSetting::getValue('wa_test_phone', '212645248916'),
            'wa_auto_confirm_on_order' => StoreSetting::getValue('wa_auto_confirm_on_order', '1') === '1',
            'wa_auto_cancel_on_reply' => StoreSetting::getValue('wa_auto_cancel_on_reply', '0') === '1',
            'auto_late_order_enabled' => StoreSetting::getValue('auto_late_order_enabled', '1') === '1',
            'auto_late_order_minutes' => StoreSetting::getValue('auto_late_order_minutes', '30'),
            'auto_low_stock_enabled' => StoreSetting::getValue('auto_low_stock_enabled', '1') === '1',
            'auto_low_stock_threshold' => StoreSetting::getValue('auto_low_stock_threshold', '3'),
            'auto_cancel_unreachable_enabled' => StoreSetting::getValue('auto_cancel_unreachable_enabled', '0') === '1',
            'auto_cancel_unreachable_hours' => StoreSetting::getValue('auto_cancel_unreachable_hours', '72'),
            'auto_review_request_enabled' => StoreSetting::getValue('auto_review_request_enabled', '0') === '1',
            'auto_review_delay_hours' => StoreSetting::getValue('auto_review_delay_hours', '48'),
            'auto_abandoned_alert_enabled' => StoreSetting::getValue('auto_abandoned_alert_enabled', '1') === '1',
            'auto_abandoned_minutes' => StoreSetting::getValue('auto_abandoned_minutes', '30'),
            'auto_daily_digest_enabled' => StoreSetting::getValue('auto_daily_digest_enabled', '1') === '1',
            'meta_pixel_enabled' => StoreSetting::getValue('meta_pixel_enabled', '0') === '1',
            'meta_pixel_id' => StoreSetting::getValue('meta_pixel_id', ''),
            'meta_capi_enabled' => StoreSetting::getValue('meta_capi_enabled', '0') === '1',
            'meta_capi_access_token' => '',
            'meta_capi_test_event_code' => StoreSetting::getValue('meta_capi_test_event_code', ''),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $hasToken = app(WhatsAppCloudService::class)->getAccessToken() !== '';
        $hasCapiToken = app(MetaConversionsService::class)->getAccessToken() !== '';

        return $schema
            ->statePath('data')
            ->components([
                Section::make('WhatsApp Cloud API Officiel (Meta — Sans VPS)')
                    ->description('Envoi automatique de confirmation COD et réception des réponses clientes via Webhook pour confirmer les commandes automatiquement.')
                    ->columns(2)
                    ->schema([
                        Toggle::make('wa_cloud_enabled')
                            ->label('Activer WhatsApp Cloud API')
                            ->inline(false),
                        Toggle::make('wa_auto_confirm_on_order')
                            ->label('Envoyer confirmation WhatsApp automatiquement à chaque nouvelle commande')
                            ->inline(false),
                        TextInput::make('wa_cloud_phone_number_id')
                            ->label('Phone Number ID (Meta)')
                            ->placeholder('Ex : 1489917740873479'),
                        TextInput::make('wa_cloud_access_token')
                            ->label('Access Token Meta (chiffré en base)')
                            ->password()
                            ->revealable()
                            ->placeholder($hasToken ? '•••••••• (déjà enregistré — laisser vide pour conserver)' : 'Collez votre Token Meta (EAA...)'),
                        TextInput::make('wa_cloud_api_version')
                            ->label('Version API Graph')
                            ->default('v25.0'),
                        TextInput::make('wa_cloud_confirm_template')
                            ->label('Nom du Template Meta (Confirmation)')
                            ->helperText('Utilisez « hello_world » pour tester immédiatement, puis votre template Utility approuvé (4 variables : nom, réf, total, ville).')
                            ->default('hello_world'),
                        Select::make('wa_cloud_confirm_lang')
                            ->label('Langue du Template')
                            ->options([
                                'en_US' => 'en_US (Test hello_world)',
                                'fr' => 'Français (fr)',
                                'ar' => 'العربية (ar)',
                            ])
                            ->default('en_US'),
                        TextInput::make('wa_test_phone')
                            ->label('Numéro de test WhatsApp (+212...)')
                            ->placeholder('212645248916'),
                        TextInput::make('wa_cloud_verify_token')
                            ->label('Webhook Verify Token (à copier dans Meta)')
                            ->helperText('Callback URL à coller dans Meta → Webhook : ' . url('/api/whatsapp/webhook')),
                        Toggle::make('wa_auto_cancel_on_reply')
                            ->label('Annuler automatiquement la commande si la cliente répond « Annuler / 3 »')
                            ->inline(false),
                    ]),

                Section::make('Règles d’Automatisation Boutique (Hostinger Cron)')
                    ->description('Exécutées automatiquement via le Cron Hostinger (php artisan schedule:run).')
                    ->columns(2)
                    ->schema([
                        Toggle::make('auto_late_order_enabled')
                            ->label('Alerte commande non confirmée (Telegram + Push)')
                            ->inline(false),
                        TextInput::make('auto_late_order_minutes')
                            ->label('Délai avant alerte (minutes)')
                            ->numeric()
                            ->minValue(5)
                            ->default(30),

                        Toggle::make('auto_low_stock_enabled')
                            ->label('Alerte stock bas Atelier (Telegram)')
                            ->inline(false),
                        TextInput::make('auto_low_stock_threshold')
                            ->label('Seuil stock bas (pièces)')
                            ->numeric()
                            ->minValue(0)
                            ->default(3),

                        Toggle::make('auto_cancel_unreachable_enabled')
                            ->label('Annuler automatiquement injoignables (≥3 tentatives) & restaurer stock')
                            ->inline(false),
                        TextInput::make('auto_cancel_unreachable_hours')
                            ->label('Après combien d’heures ?')
                            ->numeric()
                            ->minValue(24)
                            ->default(72),

                        Toggle::make('auto_review_request_enabled')
                            ->label('Demander un avis WhatsApp après livraison')
                            ->inline(false),
                        TextInput::make('auto_review_delay_hours')
                            ->label('Délai après livraison (heures)')
                            ->numeric()
                            ->minValue(12)
                            ->default(48),

                        Toggle::make('auto_abandoned_alert_enabled')
                            ->label('Alerte panier abandonné (Telegram + Push Mobile)')
                            ->inline(false),
                        TextInput::make('auto_abandoned_minutes')
                            ->label('Délai panier abandonné (minutes)')
                            ->numeric()
                            ->minValue(10)
                            ->default(30),

                        Toggle::make('auto_daily_digest_enabled')
                            ->label('Bilan quotidien automatique à 21h00 sur Telegram')
                            ->inline(false)
                            ->columnSpanFull(),
                    ]),

                Section::make('Meta Pixel & Conversions API (CAPI + Advanced Matching fbc / fbp / SHA-256)')
                    ->description('Déduplication exacte (event_id) entre Navigateur et Serveur + envoi chiffré SHA-256 (téléphone, nom, ville, pays MA, fbc, fbp) pour maximiser l’Event Match Quality (EMQ).')
                    ->columns(2)
                    ->schema([
                        Toggle::make('meta_pixel_enabled')
                            ->label('Activer Meta Pixel (Navigateur)')
                            ->inline(false),
                        Toggle::make('meta_capi_enabled')
                            ->label('Activer Meta Conversions API (Serveur CAPI)')
                            ->inline(false),
                        TextInput::make('meta_pixel_id')
                            ->label('Meta Pixel / Dataset ID')
                            ->placeholder('Ex : 1852066435938259'),
                        TextInput::make('meta_capi_access_token')
                            ->label('CAPI Access Token (Meta Events Manager → Paramètres)')
                            ->password()
                            ->revealable()
                            ->placeholder($hasCapiToken ? '•••••••• (déjà enregistré — laisser vide pour conserver)' : 'Collez le Token CAPI généré dans Meta'),
                        TextInput::make('meta_capi_test_event_code')
                            ->label('Test Event Code (optionnel — ex : TEST46036)')
                            ->helperText('Remplissez uniquement pendant vos tests dans « Événements de test », puis videz ce champ pour la production.')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('test_whatsapp')
                ->label('Tester WhatsApp')
                ->icon('heroicon-o-chat-bubble-left-right')
                ->color('success')
                ->action(function (WhatsAppCloudService $wa): void {
                    $this->save(silent: true);
                    $phone = (string) ($this->data['wa_test_phone'] ?? '');
                    $res = $wa->sendTestMessage($phone);
                    Notification::make()
                        ->title($res['ok'] ? 'WhatsApp envoyé !' : 'Échec WhatsApp')
                        ->body($res['message'])
                        ->status($res['ok'] ? 'success' : 'danger')
                        ->send();
                }),

            Action::make('run_rules')
                ->label('Exécuter les règles')
                ->icon('heroicon-o-play')
                ->color('gray')
                ->action(function (StoreAutomationService $svc): void {
                    $summary = $svc->runScheduledRules();
                    Notification::make()
                        ->title('Automations exécutées')
                        ->body("Retards: {$summary['late_orders']} · Stock bas: {$summary['low_stock']} · Annulées: {$summary['auto_cancelled']} · Avis: {$summary['review_requests']} · Abandonnés: " . ($summary['abandoned_alerts'] ?? 0))
                        ->success()
                        ->send();
                }),

            Action::make('test_capi')
                ->label('Tester Meta CAPI')
                ->icon('heroicon-o-signal')
                ->color('info')
                ->action(function (MetaConversionsService $capi): void {
                    $this->save(silent: true);
                    $res = $capi->sendTestEvent(request());
                    Notification::make()
                        ->title($res['ok'] ? 'Meta CAPI connecté !' : 'Échec Meta CAPI')
                        ->body($res['message'])
                        ->status($res['ok'] ? 'success' : 'danger')
                        ->send();
                }),

            Action::make('send_digest')
                ->label('Bilan du jour (Telegram)')
                ->icon('heroicon-o-paper-airplane')
                ->color('primary')
                ->action(function (StoreAutomationService $svc): void {
                    $res = $svc->sendDailyDigest(force: true);
                    Notification::make()
                        ->title($res['ok'] ? 'Bilan envoyé' : 'Telegram requis')
                        ->body($res['message'])
                        ->status($res['ok'] ? 'success' : 'warning')
                        ->send();
                }),

            Action::make('refresh_cache')
                ->label('Vider & Réchauffer Cache')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->action(function (StoreCacheService $cache): void {
                    $res = $cache->clearAndWarmAll();
                    Notification::make()
                        ->title('Cache vidé & réchauffé !')
                        ->body($res['message'])
                        ->success()
                        ->send();
                }),
        ];
    }

    public function save(bool $silent = false): void
    {
        $state = $this->form->getState();

        foreach ([
            'wa_cloud_enabled',
            'wa_auto_confirm_on_order',
            'wa_auto_cancel_on_reply',
            'auto_late_order_enabled',
            'auto_low_stock_enabled',
            'auto_cancel_unreachable_enabled',
            'auto_review_request_enabled',
            'auto_abandoned_alert_enabled',
            'auto_daily_digest_enabled',
            'meta_pixel_enabled',
            'meta_capi_enabled',
        ] as $boolKey) {
            StoreSetting::setValue($boolKey, ! empty($state[$boolKey]) ? '1' : '0', str_starts_with($boolKey, 'meta_') ? 'pixels' : 'automation');
        }

        foreach ([
            'wa_cloud_phone_number_id',
            'wa_cloud_api_version',
            'wa_cloud_confirm_template',
            'wa_cloud_confirm_lang',
            'wa_cloud_review_template',
            'wa_cloud_verify_token',
            'wa_test_phone',
            'auto_late_order_minutes',
            'auto_low_stock_threshold',
            'auto_cancel_unreachable_hours',
            'auto_review_delay_hours',
            'auto_abandoned_minutes',
            'meta_pixel_id',
            'meta_capi_test_event_code',
        ] as $textKey) {
            StoreSetting::setValue($textKey, trim((string) ($state[$textKey] ?? '')), str_starts_with($textKey, 'meta_') ? 'pixels' : 'automation');
        }

        $newToken = trim((string) ($state['wa_cloud_access_token'] ?? ''));
        if ($newToken !== '') {
            StoreSetting::setValue('wa_cloud_access_token', Crypt::encryptString($newToken), 'automation');
            $this->data['wa_cloud_access_token'] = '';
        }

        $newCapiToken = trim((string) ($state['meta_capi_access_token'] ?? ''));
        if ($newCapiToken !== '') {
            StoreSetting::setValue('meta_capi_access_token', Crypt::encryptString($newCapiToken), 'pixels');
            $this->data['meta_capi_access_token'] = '';
        }

        if (! $silent) {
            Notification::make()->title('Paramètres d’automatisation enregistrés')->success()->send();
        }
    }

    public function getViewData(): array
    {
        return [
            'webhookUrl' => url('/api/whatsapp/webhook'),
            'verifyToken' => app(WhatsAppCloudService::class)->getVerifyToken(),
            'logs' => AutomationLog::with('order')->latest('created_at')->limit(25)->get(),
        ];
    }
}
