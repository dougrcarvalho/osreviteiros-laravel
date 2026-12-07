<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faq_categorias', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('slug')->unique();
            $table->string('descricao')->nullable();
            $table->string('icone', 50)->default('ti-help-circle');
            $table->unsignedInteger('ordem')->default(0);
            $table->boolean('ativa')->default(true);
            $table->timestamps();
        });

        Schema::create('faq_artigos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faq_categoria_id')->constrained('faq_categorias')->restrictOnDelete();
            $table->string('titulo');
            $table->string('slug')->unique();
            $table->longText('conteudo');
            $table->longText('busca_texto')->nullable();
            $table->unsignedInteger('ordem')->default(0);
            $table->boolean('publicado')->default(true);
            $table->unsignedInteger('votos_sim')->default(0);
            $table->unsignedInteger('votos_nao')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faq_artigos');
        Schema::dropIfExists('faq_categorias');
    }
};
