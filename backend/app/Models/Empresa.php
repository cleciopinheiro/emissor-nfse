<?php

namespace App\Models;

use App\Enums\RegimeTributario;
use App\Support\Documento;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Empresa extends Model
{
    use HasFactory;

    protected $fillable = [
        'cnpj',
        'razao_social',
        'nome_fantasia',
        'inscricao_municipal',
        'email',
        'telefone',
        'endereco',
        'codigo_municipio',
        'regime_tributario',
        'aliquota_iss',
    ];

    protected function casts(): array
    {
        return [
            'regime_tributario' => RegimeTributario::class,
            'aliquota_iss' => 'decimal:2',
            'ultimo_numero_dps' => 'integer',
            'ultimo_numero_nfse' => 'integer',
        ];
    }

    public function notasFiscais(): HasMany
    {
        return $this->hasMany(NotaFiscal::class);
    }

    protected function cnpj(): Attribute
    {
        return Attribute::make(set: fn (?string $valor) => Documento::limpar($valor));
    }

    public function municipio(): ?array
    {
        return config("nfse.municipios.{$this->codigo_municipio}");
    }

    public function municipioFormatado(): string
    {
        $municipio = $this->municipio();

        return $municipio ? "{$municipio['nome']}/{$municipio['uf']}" : $this->codigo_municipio;
    }
}
