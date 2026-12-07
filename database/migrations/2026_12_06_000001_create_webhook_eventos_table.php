<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webhook_eventos', function (Blueprint $table) {
            $table->id();
            $table->string('gateway', 20);
            $table->string('plano', 20);
            $table->string('email')->nullable()->index();
            $table->string('status', 100)->nullable();
            $table->string('transacao', 100)->nullable()->index();
            $table->string('resultado')->nullable();
            $table->json('payload');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_eventos');
    }
};
