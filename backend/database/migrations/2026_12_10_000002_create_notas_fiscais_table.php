<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notas_fiscais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->restrictOnDelete();

            // DPS (Declaração de Prestação de Serviço): documento enviado pelo emissor.
            $table->string('serie_dps', 5)->default('1');
            $table->unsignedBigInteger('numero_dps');

            // Dados atribuídos na autorização.
            $table->unsignedBigInteger('numero_nfse')->nullable();
            $table->string('codigo_verificacao', 8)->nullable();
            $table->string('chave_acesso', 50)->nullable()->unique();
            $table->string('status', 20)->index();
            $table->string('codigo_rejeicao', 10)->nullable();
            $table->string('motivo_rejeicao')->nullable();

            $table->date('competencia');
            $table->timestamp('data_emissao');
            $table->timestamp('data_autorizacao')->nullable();
            $table->timestamp('data_cancelamento')->nullable();
            $table->string('motivo_cancelamento')->nullable();

            // Tomador do serviço.
            $table->string('tomador_documento', 14);
            $table->string('tomador_nome', 150);
            $table->string('tomador_email', 150)->nullable();

            // Serviço e valores.
            $table->string('codigo_servico', 5);
            $table->text('discriminacao');
            $table->decimal('valor_servicos', 15, 2);
            $table->decimal('aliquota_iss', 5, 2);
            $table->decimal('valor_iss', 15, 2);
            $table->boolean('iss_retido')->default(false);
            $table->decimal('valor_liquido', 15, 2);

            $table->longText('xml')->nullable();
            $table->timestamps();

            $table->unique(['empresa_id', 'serie_dps', 'numero_dps']);
            $table->unique(['empresa_id', 'numero_nfse']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notas_fiscais');
    }
};
