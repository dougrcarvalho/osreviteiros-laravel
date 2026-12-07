<?php

namespace App\Filament\Resources\FaqArtigos;

use App\Filament\Resources\FaqArtigos\Pages\CreateFaqArtigo;
use App\Filament\Resources\FaqArtigos\Pages\EditFaqArtigo;
use App\Filament\Resources\FaqArtigos\Pages\ListFaqArtigos;
use App\Models\FaqArtigo;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class FaqArtigoResource extends Resource
{
    protected static ?string $model = FaqArtigo::class;

    // Rótulos em caixa de frase (o padrão do Filament capitaliza cada palavra)
    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Central de ajuda';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'pergunta';

    protected static ?string $pluralModelLabel = 'Perguntas e respostas';

    protected static ?string $slug = 'faq-perguntas';

    protected static ?string $recordTitleAttribute = 'titulo';

    // O model usa o slug nas URLs públicas; no painel o endereço de edição é pelo id (o slug é editável)
    protected static ?string $recordRouteKeyName = 'id';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('titulo')
                ->label('Pergunta')
                ->required()
                ->maxLength(255)
                ->columnSpanFull()
                ->live(onBlur: true)
                ->afterStateUpdated(function (Get $get, Set $set, ?string $state, string $operation) {
                    if ($operation === 'create' && blank($get('slug'))) {
                        $set('slug', Str::slug((string) $state));
                    }
                }),
            Select::make('faq_categoria_id')
                ->label('Categoria')
                ->relationship('categoria', 'nome', fn ($query) => $query->orderBy('ordem'))
                ->preload()
                ->required(),
            TextInput::make('slug')
                ->label('Endereço (slug)')
                ->required()
                ->maxLength(255)
                ->regex('/^[a-z0-9-]+$/')
                ->unique(ignoreRecord: true)
                ->helperText('/artigos/slug. Alterar depois quebra links já divulgados.'),
            RichEditor::make('conteudo')
                ->label('Resposta')
                ->required()
                ->columnSpanFull()
                ->toolbarButtons([
                    ['bold', 'italic', 'underline', 'link'],
                    ['h2', 'h3'],
                    ['bulletList', 'orderedList', 'blockquote'],
                    ['table', 'attachFiles'],
                    ['undo', 'redo'],
                ])
                ->fileAttachmentsDisk('public')
                ->fileAttachmentsDirectory('faq')
                ->fileAttachmentsVisibility('public')
                ->fileAttachmentsAcceptedFileTypes(['image/png', 'image/jpeg', 'image/webp', 'image/gif'])
                ->fileAttachmentsMaxSize(5120),
            TextInput::make('ordem')->label('Ordem na categoria')->numeric()->minValue(0)->required()->default(0),
            Toggle::make('publicado')->label('Publicada')->default(true)->inline(false)->helperText('Desligado, fica só no painel (rascunho).'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort(fn ($query) => $query->orderBy('faq_categoria_id')->orderBy('ordem'))
            ->columns([
                TextColumn::make('titulo')->label('Pergunta')->searchable(['titulo', 'busca_texto'])->weight('semibold')->wrap(),
                TextColumn::make('categoria.nome')->label('Categoria')->badge(),
                TextColumn::make('ordem')->label('Ordem')->sortable(),
                TextColumn::make('votos_sim')->label('Ajudou')->sortable(),
                TextColumn::make('votos_nao')->label('Não ajudou')->sortable(),
                ToggleColumn::make('publicado')->label('Publicada'),
                TextColumn::make('updated_at')->label('Atualizada')->dateTime('d/m/Y H:i')->sortable()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('faq_categoria_id')->label('Categoria')->relationship('categoria', 'nome'),
            ])
            ->recordActions([
                Action::make('ver')
                    ->label('Ver no site')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (FaqArtigo $record) => $record->urlPublica(), shouldOpenInNewTab: true)
                    ->visible(fn (FaqArtigo $record) => $record->publicado && $record->categoria->ativa),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListFaqArtigos::route('/'),
            'create' => CreateFaqArtigo::route('/create'),
            'edit'   => EditFaqArtigo::route('/{record}/edit'),
        ];
    }
}
