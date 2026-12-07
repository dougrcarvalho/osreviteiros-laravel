<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Coleção de perguntas da central de ajuda (subdomínio FAQ) */
#[Fillable(['nome', 'slug', 'descricao', 'icone', 'ordem', 'ativa'])]
class FaqCategoria extends Model
{
    use Auditavel;

    protected $table = 'faq_categorias';

    protected function casts(): array
    {
        return ['ativa' => 'boolean'];
    }

    public static function rotuloAuditoria(): string
    {
        return 'Categoria do FAQ';
    }

    public function artigos(): HasMany
    {
        return $this->hasMany(FaqArtigo::class);
    }

    public function scopeAtivas(Builder $query): Builder
    {
        return $query->where('ativa', true)->orderBy('ordem')->orderBy('nome');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
