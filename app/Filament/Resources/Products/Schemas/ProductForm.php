<?php

namespace App\Filament\Resources\Products\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identité & Tarification')
                ->columns(2)
                ->schema([
                    Select::make('collection_id')->relationship('collection', 'name_fr')->label('Collection')->required(),
                    TextInput::make('slug')->required()->unique(ignoreRecord: true),
                    TextInput::make('name_fr')->label('Nom (FR)')->required(),
                    TextInput::make('name_ar')->label('الاسم (AR)')->required(),
                    TextInput::make('subtitle_fr')->label('Sous-titre (FR)'),
                    TextInput::make('subtitle_ar')->label('العنوان الفرعي (AR)'),
                    TextInput::make('price')->label('Prix de vente (MAD)')->numeric()->required(),
                    TextInput::make('cost_price')->label('Coût de fabrication (MAD)')->numeric()->default(0),
                    Toggle::make('is_active')->label('Actif')->default(true),
                    Toggle::make('is_new')->label('Nouveauté')->default(false),
                    Toggle::make('allow_preorder')
                        ->label('Autoriser la réservation (Précommande) si rupture de stock')
                        ->helperText('Si désactivé, le produit affiche « Rupture de stock » lorsque le stock est à 0.')
                        ->default(false)
                        ->columnSpanFull(),
                    TextInput::make('preorder_note_fr')
                        ->label('Note de réservation (FR)')
                        ->placeholder('Ex : Confection atelier sous 5–7 jours · Paiement à la livraison'),
                    TextInput::make('preorder_note_ar')
                        ->label('ملاحظة الحجز المسبق (AR)')
                        ->placeholder('مثال: يُجهّز في المشغل خلال 5–7 أيام · الدفع عند الاستلام'),
                ]),

            Section::make('Offre Duo / Remise Multi-pièces')
                ->description('Activez ou désactivez l’offre spéciale pour ce modèle uniquement. Si désactivée, aucune offre n’apparaît sur la fiche produit.')
                ->columns(3)
                ->schema([
                    Toggle::make('duo_offer_enabled')
                        ->label('Activer l’offre sur ce produit')
                        ->default(false)
                        ->live()
                        ->inline(false),
                    TextInput::make('duo_offer_min_qty')
                        ->label('Quantité minimale')
                        ->numeric()
                        ->minValue(2)
                        ->maxValue(10)
                        ->default(2)
                        ->visible(fn ($get): bool => (bool) $get('duo_offer_enabled')),
                    TextInput::make('duo_offer_percent')
                        ->label('Remise (%)')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(50)
                        ->suffix('%')
                        ->default(10)
                        ->visible(fn ($get): bool => (bool) $get('duo_offer_enabled')),
                ]),

            Section::make('Variantes, Couleurs, SKUs & Stock')
                ->schema([
                    Repeater::make('variants')
                        ->relationship()
                        ->columns(5)
                        ->schema([
                            Select::make('color_id')->relationship('color', 'name_fr')->label('Teinte')->required(),
                            TextInput::make('sku')->label('SKU')->required(),
                            TextInput::make('stock_quantity')->label('Stock')->numeric()->default(0)->required(),
                            FileUpload::make('variant_image')
                                ->label('Photo couleur')
                                ->image()
                                ->imageResizeMode('contain')
                                ->imageResizeTargetWidth('1200')
                                ->imageResizeUpscale(false)
                                ->disk('public')
                                ->visibility('public')
                                ->directory('products/variants'),
                            Toggle::make('is_active')->label('Active')->default(true),
                        ])
                        ->addActionLabel('Ajouter une variante / teinte'),
                ]),

            Section::make('Contenu & Spécifications')
                ->columns(2)
                ->schema([
                    Textarea::make('description_fr')->label('Description (FR)')->rows(3)->required(),
                    Textarea::make('description_ar')->label('الوصف (AR)')->rows(3),
                    TextInput::make('dimensions_fr')->label('Dimensions (FR)'),
                    TextInput::make('dimensions_ar')->label('الأبعاد (AR)'),
                    Textarea::make('materials_fr')->label('Matières (FR)')->rows(2),
                    Textarea::make('interior_fr')->label('Organisation intérieure (FR)')->rows(2),
                    Textarea::make('functional_details_fr')->label('Détails fonctionnels (FR)')->rows(2),
                    Textarea::make('care_fr')->label('Entretien (FR)')->rows(2),
                ]),

            Section::make('Médias & SEO')
                ->columns(2)
                ->schema([
                    FileUpload::make('primary_image')
                        ->label('Image principale')
                        ->image()
                        ->imageResizeMode('contain')
                        ->imageResizeTargetWidth('1400')
                        ->imageResizeUpscale(false)
                        ->disk('public')
                        ->visibility('public')
                        ->directory('products'),
                    FileUpload::make('secondary_image')
                        ->label('Image secondaire (Hover)')
                        ->image()
                        ->imageResizeMode('contain')
                        ->imageResizeTargetWidth('1400')
                        ->imageResizeUpscale(false)
                        ->disk('public')
                        ->visibility('public')
                        ->directory('products'),
                    FileUpload::make('gallery_images')
                        ->label('Galerie photos produit (plusieurs angles)')
                        ->image()
                        ->imageResizeMode('contain')
                        ->imageResizeTargetWidth('1400')
                        ->imageResizeUpscale(false)
                        ->multiple()
                        ->reorderable()
                        ->disk('public')
                        ->visibility('public')
                        ->directory('products')
                        ->columnSpanFull(),
                    TextInput::make('video_url')->label('URL Vidéo produit (optionnel)'),
                    TextInput::make('meta_title')->label('SEO Meta Title'),
                    Textarea::make('meta_description')->label('SEO Meta Description')->columnSpanFull(),
                ]),
        ]);
    }
}
