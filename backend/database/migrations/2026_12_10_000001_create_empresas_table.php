<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empresas', function (Blueprint $table) {
            $table->id();
            $table->string('cnpj', 14)->unique();
            $table->string('razao_social', 150);
            $table->string('nome_fantasia', 150)->nullable();
            $table->string('inscricao_municipal', 20);
            $table->string('email', 150);
            $table->string('telefone', 20)->nullable();
            $table->string('endereco', 200)->nullable();
            $table->char('codigo_municipio', 7);
            $table->string('regime_tributario', 30);
            $table->decimal('aliquota_iss', 5, 2);

            // Controle de numeração, sempre alterado com lock pessimista.
            $table->unsignedBigInteger('ultimo_numero_dps')->default(0);
            $table->unsignedBigInteger('ultimo_numero_nfse')->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empresas');
    }
};
