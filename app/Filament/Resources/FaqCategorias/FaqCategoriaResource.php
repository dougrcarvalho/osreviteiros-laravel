<?php

namespace App\Filament\Resources\FaqCategorias;

use App\Filament\Resources\FaqCategorias\Pages\ManageFaqCategorias;
use App\Models\FaqCategoria;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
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
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use UnitEnum;

class FaqCategoriaResource extends Resource
{
    /** Ícones Tabler oferecidos para os cards da central */
    private const ICONES = [
        'ti-help-circle'  => 'Interrogação',
        'ti-book'         => 'Livro',
        'ti-user-circle'  => 'Usuário',
        'ti-credit-card'  => 'Cartão',
        'ti-plug'         => 'Plugin',
        'ti-download'     => 'Download',
        'ti-settings'     => 'Configurações',
        'ti-box'          => 'Família (caixa)',
        'ti-texture'      => 'Textura',
        'ti-building'     => 'Projeto (prédio)',
        'ti-school'       => 'Cursos',
        'ti-users'        => 'Equipes',
        'ti-headset'      => 'Suporte',
    ];

    protected static ?string $model = FaqCategoria::class;

    // Rótulos em caixa de frase (o padrão do Filament capitaliza cada palavra)
    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolder;

    protected static string|UnitEnum|null $navigationGroup = 'Central de ajuda';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'categoria';

    protected static ?string $pluralModelLabel = 'Categorias do FAQ';

    protected static ?string $navigationLabel = 'Categorias';

    protected static ?string $slug = 'faq-categorias';

    protected static ?string $recordTitleAttribute = 'nome';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('nome')
                ->label('Nome')
                ->required()
                ->maxLength(255)
                ->live(onBlur: true)
                ->afterStateUpdated(function (Get $get, Set $set, ?string $state, string $operation) {
                    if ($operation === 'create' && blank($get('slug'))) {
                        $set('slug', Str::slug((string) $state));
                    }
                }),
            TextInput::make('slug')
                ->label('Endereço (slug)')
                ->required()
                ->maxLength(255)
                ->regex('/^[a-z0-9-]+$/')
                ->unique(ignoreRecord: true)
                ->helperText('/colecoes/slug. Alterar depois quebra links já divulgados.'),
            TextInput::make('descricao')->label('Descrição curta')->maxLength(255)->columnSpanFull(),
            Select::make('icone')->label('Ícone')->options(self::ICONES)->default('ti-help-circle')->required(),
            TextInput::make('ordem')->label('Ordem de exibição')->numeric()->minValue(0)->required()
                ->default(fn () => (int) FaqCategoria::max('ordem') + 1),
            Toggle::make('ativa')->label('Ativa')->default(true)->helperText('Desativada, some da central junto com as perguntas.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('artigos'))
            ->defaultSort('ordem')
            ->reorderable('ordem')
            ->paginated(false)
            ->columns([
                TextColumn::make('nome')->label('Nome')->weight('semibold')->description(fn (FaqCategoria $record) => $record->descricao),
                TextColumn::make('artigos_count')->label('Perguntas')->numeric(),
                ToggleColumn::make('ativa')->label('Ativa'),
            ])
            ->recordActions([
                Action::make('ver')
                    ->label('Ver no site')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (FaqCategoria $record) => route('faq.colecao', $record), shouldOpenInNewTab: true)
                    ->visible(fn (FaqCategoria $record) => $record->ativa),
                EditAction::make(),
                DeleteAction::make()
                    ->disabled(fn (FaqCategoria $record) => $record->artigos_count > 0)
                    ->tooltip(fn (FaqCategoria $record) => $record->artigos_count > 0 ? 'Mova ou exclua as perguntas antes' : null),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageFaqCategorias::route('/'),
        ];
    }
}
