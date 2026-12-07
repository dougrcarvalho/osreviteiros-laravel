<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Pergunta e resposta da central de ajuda */
#[Fillable(['faq_categoria_id', 'titulo', 'slug', 'conteudo', 'ordem', 'publicado'])]
class FaqArtigo extends Model
{
    use Auditavel;

    protected $table = 'faq_artigos';

    protected function casts(): array
    {
        return ['publicado' => 'boolean'];
    }

    protected static function booted(): void
    {
        // Texto sem HTML, para a busca não casar com nomes de tags e endereços de links
        static::saving(function (self $artigo) {
            $artigo->busca_texto = $artigo->titulo.' '.self::textoPuro((string) $artigo->conteudo);
        });
    }

    public static function textoPuro(string $html): string
    {
        $html  = preg_replace('#<(script|style)\b.*?</\1>#is', ' ', $html);
        $texto = html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5);

        return trim(preg_replace('/\s+/u', ' ', $texto));
    }

    public static function rotuloAuditoria(): string
    {
        return 'Pergunta do FAQ';
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(FaqCategoria::class, 'faq_categoria_id');
    }

    /** Publicados em categoria ativa */
    public function scopeVisiveis(Builder $query): Builder
    {
        return $query->where('publicado', true)->whereHas('categoria', fn (Builder $query) => $query->where('ativa', true));
    }

    /** Todas as palavras precisam aparecer (o collation ignora acentos e caixa) */
    public function scopeBuscar(Builder $query, string $termo): Builder
    {
        foreach (array_slice(preg_split('/\s+/u', trim($termo), -1, PREG_SPLIT_NO_EMPTY), 0, 8) as $palavra) {
            $query->where('busca_texto', 'like', '%'.addcslashes($palavra, '%_\\').'%');
        }

        return $query;
    }

    public function resumo(int $limite = 160): string
    {
        return Str::limit(self::textoPuro((string) $this->conteudo), $limite);
    }

    public function urlPublica(): string
    {
        return route('faq.artigo', $this->slug);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
