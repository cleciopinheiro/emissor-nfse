<?php

namespace App\Http\Controllers;

use App\Enums\RegimeTributario;
use Illuminate\Http\JsonResponse;

/**
 * Listas auxiliares usadas pelos formulários do frontend.
 */
class OpcoesController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'municipios' => collect(config('nfse.municipios'))
                ->map(fn (array $m, string $codigo) => [
                    'codigo' => $codigo,
                    'nome' => "{$m['nome']}/{$m['uf']}",
                ])
                ->sortBy('nome')
                ->values(),
            'regimes_tributarios' => collect(RegimeTributario::cases())
                ->map(fn (RegimeTributario $r) => ['valor' => $r->value, 'descricao' => $r->descricao()]),
            'servicos' => collect(config('nfse.servicos'))
                ->map(fn (string $descricao, string $codigo) => [
                    'codigo' => $codigo,
                    'descricao' => "{$codigo} - {$descricao}",
                ])
                ->values(),
        ]);
    }
}
