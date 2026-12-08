<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solicitacoes_cancelamento', function (Blueprint $table) {
            // Preenchido quando o gateway confirma o cancelamento: fim do período pago
            $table->timestamp('efetivar_em')->nullable()->index();
            // Plano que entra no lugar (vazio = grátis)
            $table->foreignId('plano_destino_id')->nullable()->constrained('planos')->nullOnDelete();
        });

        // Link "defina sua senha" de quem comprou sem ter conta (validade maior que a da redefinição)
        Schema::create('convite_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('convite_tokens');

        Schema::table('solicitacoes_cancelamento', function (Blueprint $table) {
            $table->dropConstrainedForeignId('plano_destino_id');
            $table->dropIndex(['efetivar_em']);
            $table->dropColumn('efetivar_em');
        });
    }
};
