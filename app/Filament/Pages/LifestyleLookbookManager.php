<?php

namespace App\Filament\Pages;

use App\Models\HomepageSection;
use App\Models\Product;
use App\Services\StoreCacheService;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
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

class LifestyleLookbookManager extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCamera;

    protected static ?string $navigationLabel = 'Lookbook Lifestyle (Accueil)';

    protected static ?string $title = 'Lookbook Lifestyle — Shop the Look';

    protected static string|\UnitEnum|null $navigationGroup = 'Boutique & Identité';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.lifestyle-lookbook-manager';

    public ?array $data = [];

    public function mount(): void
    {
        $row = HomepageSection::where('key', 'lifestyle_looks')->first();
        $content = is_array($row?->content) ? $row->content : [];

        $this->form->fill([
            'show_section' => $row ? (bool) $row->is_active : true,
            'eyebrow' => (string) ($content['eyebrow'] ?? 'LOOKBOOK / 01'),
            'heading' => (string) ($content['heading'] ?? 'WORN IN MOTION.'),
            'items' => array_values(array_filter(
                is_array($content['items'] ?? null) ? $content['items'] : [],
                static fn ($item): bool => is_array($item)
            )),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $productOptions = Product::orderBy('sort_order')
            ->get()
            ->mapWithKeys(fn (Product $p): array => [
                $p->id => $p->name_fr . ' — ' . number_format((float) $p->price, 0, ',', ' ') . ' MAD',
            ])
            ->all();

        return $schema
            ->statePath('data')
            ->components([
                Section::make('Paramètres du Lookbook Lifestyle')
                    ->description('Gérez les photos portées (personnes portant les sacs ADRIN) affichées directement sous « THE BLACK DROP » sur la page d’accueil. Chaque photo peut être liée directement à la fiche produit correspondante.')
                    ->columns(3)
                    ->schema([
                        Toggle::make('show_section')
                            ->label('Afficher la section sur l’accueil')
                            ->inline(false)
                            ->default(true),
                        TextInput::make('eyebrow')
                            ->label('Étiquette discrète')
                            ->placeholder('LOOKBOOK / 01')
                            ->maxLength(40)
                            ->required(),
                        TextInput::make('heading')
                            ->label('Titre principal')
                            ->placeholder('WORN IN MOTION.')
                            ->maxLength(40)
                            ->required(),
                    ]),

                Section::make('Photos Lifestyle — Shop the Look')
                    ->description('Téléversez vos photos portrait (format 4:5 recommandé, idéalement personnes portant le sac en ville, au sport ou en voyage). Tant qu’aucune photo n’est ajoutée ici, des visuels éditoriaux par défaut s’affichent automatiquement.')
                    ->schema([
                        Repeater::make('items')
                            ->label('Looks affichés')
                            ->reorderable()
                            ->collapsible()
                            ->cloneable()
                            ->defaultItems(0)
                            ->addActionLabel('Ajouter une photo Lifestyle')
                            ->itemLabel(function (array $state) use ($productOptions): string {
                                $parts = [];
                                if (! empty($state['caption'])) {
                                    $parts[] = strtoupper((string) $state['caption']);
                                }
                                if (! empty($state['product_id']) && isset($productOptions[$state['product_id']])) {
                                    $parts[] = $productOptions[$state['product_id']];
                                }

                                return $parts !== [] ? implode(' · ', $parts) : 'Nouveau look Lifestyle';
                            })
                            ->columns(2)
                            ->schema([
                                FileUpload::make('image')
                                    ->label('Photo Lifestyle (4:5 portrait recommandé)')
                                    ->image()
                                    ->imageResizeMode('contain')
                                    ->imageResizeTargetWidth('1200')
                                    ->imageResizeUpscale(false)
                                    ->disk('public')
                                    ->directory('lifestyle')
                                    ->visibility('public')
                                    ->imagePreviewHeight('140')
                                    ->required()
                                    ->columnSpanFull(),
                                Select::make('product_id')
                                    ->label('Produit lié (Shop the Look)')
                                    ->options($productOptions)
                                    ->searchable()
                                    ->nullable()
                                    ->placeholder('Aucun produit spécifique (ouvre la collection)')
                                    ->helperText('Affiché discrètement sous la photo avec lien direct vers la fiche produit.'),
                                TextInput::make('caption')
                                    ->label('Lieu / Ambiance (2–3 mots max, optionnel)')
                                    ->placeholder('Ex : CASABLANCA · CITY ou GYM · STUDIO')
                                    ->maxLength(36),
                                Toggle::make('is_active')
                                    ->label('Visible sur la boutique')
                                    ->default(true)
                                    ->inline(false),
                            ]),
                    ]),
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        $cleanItems = [];
        foreach (($state['items'] ?? []) as $item) {
            if (! is_array($item) || empty($item['image'])) {
                continue;
            }

            $cleanItems[] = [
                'image' => (string) $item['image'],
                'product_id' => ! empty($item['product_id']) ? (int) $item['product_id'] : null,
                'caption' => trim((string) ($item['caption'] ?? '')),
                'is_active' => (bool) ($item['is_active'] ?? true),
            ];
        }

        HomepageSection::updateOrCreate(
            ['key' => 'lifestyle_looks'],
            [
                'title' => 'Lookbook Lifestyle (Accueil)',
                'content' => [
                    'eyebrow' => trim((string) ($state['eyebrow'] ?? 'LOOKBOOK / 01')) ?: 'LOOKBOOK / 01',
                    'heading' => trim((string) ($state['heading'] ?? 'WORN IN MOTION.')) ?: 'WORN IN MOTION.',
                    'items' => $cleanItems,
                ],
                'is_active' => (bool) ($state['show_section'] ?? true),
                'sort_order' => 30,
            ]
        );

        app(StoreCacheService::class)->clearStorefrontData();

        Notification::make()
            ->title('Lookbook Lifestyle enregistré')
            ->body(count($cleanItems) > 0
                ? count($cleanItems) . ' photo(s) Lifestyle publiée(s) et cache boutique actualisé.'
                : 'Section mise à jour (visuels éditoriaux par défaut actifs jusqu’à l’ajout de vos photos).')
            ->success()
            ->send();
    }
}
