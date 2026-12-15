<?php

namespace App\Filament\Resources\Collections;

use App\Filament\Resources\Collections\Pages\ManageCollections;
use App\Models\Collection;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CollectionResource extends Resource
{
    protected static ?string $model = Collection::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?string $navigationLabel = 'Collections';

    protected static string|\UnitEnum|null $navigationGroup = 'Catalogue & Stock';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name_fr')->label('Nom (FR)')->required(),
            TextInput::make('name_ar')->label('الاسم (AR)')->required(),
            TextInput::make('slug')->required()->unique(ignoreRecord: true),
            TextInput::make('sort_order')->label('Ordre')->numeric()->default(0),
            Textarea::make('description_fr')->label('Description (FR)')->columnSpanFull(),
            Textarea::make('description_ar')->label('الوصف (AR)')->columnSpanFull(),
            FileUpload::make('banner_image')
                ->label('Bannière')
                ->image()
                ->imageResizeMode('contain')
                ->imageResizeTargetWidth('1400')
                ->imageResizeUpscale(false)
                ->disk('public')
                ->visibility('public')
                ->directory('collections'),
            Toggle::make('is_active')->label('Active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name_fr')->label('Collection')->searchable()->weight('bold'),
                TextColumn::make('name_ar')->label('العربية'),
                TextColumn::make('slug'),
                TextColumn::make('products_count')->counts('products')->label('Produits'),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCollections::route('/')];
    }
}
