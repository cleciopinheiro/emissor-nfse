<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nota_fiscal_eventos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nota_fiscal_id')->constrained('notas_fiscais')->cascadeOnDelete();
            $table->string('etapa', 40);
            $table->string('situacao', 10); // sucesso | erro | info
            $table->string('mensagem');
            $table->json('dados')->nullable();
            // Precisão de milissegundos para medir a duração de cada etapa.
            $table->timestamp('ocorrido_em', 3)->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nota_fiscal_eventos');
    }
};
