<?php

namespace App\Models;

use App\Enums\EtapaEmissao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotaFiscalEvento extends Model
{
    public const SUCESSO = 'sucesso';

    public const ERRO = 'erro';

    public const INFO = 'info';

    protected $table = 'nota_fiscal_eventos';

    public $timestamps = false;

    /** Grava os milissegundos, que o formato padrão do Eloquent descartaria. */
    protected $dateFormat = 'Y-m-d H:i:s.v';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'etapa' => EtapaEmissao::class,
            'dados' => 'array',
            'ocorrido_em' => 'datetime',
        ];
    }

    public function notaFiscal(): BelongsTo
    {
        return $this->belongsTo(NotaFiscal::class);
    }
}
