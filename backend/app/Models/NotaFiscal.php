<?php

namespace App\Models;

use App\Enums\StatusNota;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotaFiscal extends Model
{
    use HasFactory;

    protected $table = 'notas_fiscais';

    protected $guarded = ['id'];

    protected $hidden = ['xml'];

    protected function casts(): array
    {
        return [
            'status' => StatusNota::class,
            'competencia' => 'date',
            'data_emissao' => 'datetime',
            'data_autorizacao' => 'datetime',
            'data_cancelamento' => 'datetime',
            'valor_servicos' => 'decimal:2',
            'aliquota_iss' => 'decimal:2',
            'valor_iss' => 'decimal:2',
            'valor_liquido' => 'decimal:2',
            'iss_retido' => 'boolean',
            'numero_dps' => 'integer',
            'numero_nfse' => 'integer',
        ];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function descricaoServico(): string
    {
        // Acesso direto ao array: o código contém ponto ("17.19"), que o config() trataria como separador.
        return config('nfse.servicos')[$this->codigo_servico] ?? '';
    }
}
