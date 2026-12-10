<?php

namespace App\Http\Controllers;

use App\Enums\EtapaEmissao;
use App\Enums\StatusNota;
use App\Http\Resources\HistoricoEmissaoResource;
use App\Http\Resources\NotaFiscalEventoResource;
use App\Http\Resources\NotaFiscalResource;
use App\Models\NotaFiscal;
use App\Models\NotaFiscalEvento;
use App\Support\SinalWorker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MonitoramentoController extends Controller
{
    /** Quantidade de notas autorizadas usadas no cálculo do tempo médio. */
    private const AMOSTRA_TEMPO_MEDIO = 50;

    /**
     * Painel geral: saúde do worker, fila, indicadores do dia e eventos recentes.
     */
    public function painel(): JsonResponse
    {
        $hoje = NotaFiscal::query()
            ->where('data_emissao', '>=', today())
            ->selectRaw('status, count(*) as quantidade')
            ->groupBy('status')
            ->pluck('quantidade', 'status');

        $finalizadasHoje = $hoje->except(StatusNota::Processando->value)->sum();
        $ultimoSinal = SinalWorker::ultimoSinal();

        $eventos = NotaFiscalEvento::query()
            ->with('notaFiscal.empresa')
            ->latest('ocorrido_em')
            ->latest('id')
            ->limit(40)
            ->get();

        return response()->json(['data' => [
            'worker' => [
                'online' => SinalWorker::online(),
                'ultimo_sinal' => $ultimoSinal?->toIso8601String(),
            ],
            'fila' => [
                'pendentes' => DB::table('jobs')->count(),
                'falhas' => DB::table('failed_jobs')->count(),
            ],
            'notas' => [
                'processando' => NotaFiscal::where('status', StatusNota::Processando)->count(),
                'hoje' => collect(StatusNota::cases())
                    ->mapWithKeys(fn (StatusNota $s) => [$s->value => (int) ($hoje[$s->value] ?? 0)]),
            ],
            'taxa_rejeicao_hoje' => $finalizadasHoje > 0
                ? round(($hoje[StatusNota::Rejeitada->value] ?? 0) / $finalizadasHoje * 100, 1)
                : null,
            'tempo_medio_autorizacao_ms' => $this->tempoMedioAutorizacao(),
            'eventos' => NotaFiscalEventoResource::collection($eventos),
        ]]);
    }

    /**
     * Histórico de emissões: todas as notas com o resumo do seu log (etapas, início, fim e duração).
     */
    public function historico(Request $request): AnonymousResourceCollection
    {
        $filtros = $request->validate([
            'nota_id' => ['nullable', 'integer'],
            'empresa_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::enum(StatusNota::class)],
            'busca' => ['nullable', 'string', 'max:100'],
            'data_inicio' => ['nullable', 'date'],
            'data_fim' => ['nullable', 'date', 'after_or_equal:data_inicio'],
            'por_pagina' => ['nullable', 'integer', 'between:5,100'],
        ]);

        $notas = NotaFiscal::query()
            ->with('empresa')
            ->withCount('eventos')
            ->withMin('eventos as inicio_processo', 'ocorrido_em')
            ->withMax('eventos as fim_processo', 'ocorrido_em')
            ->when($filtros['nota_id'] ?? null, fn ($q, $id) => $q->whereKey($id))
            ->when($filtros['empresa_id'] ?? null, fn ($q, $id) => $q->where('empresa_id', $id))
            ->when($filtros['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filtros['data_inicio'] ?? null, fn ($q, $data) => $q->whereDate('data_emissao', '>=', $data))
            ->when($filtros['data_fim'] ?? null, fn ($q, $data) => $q->whereDate('data_emissao', '<=', $data))
            ->when($filtros['busca'] ?? null, fn ($q, $busca) => $q->where(fn ($q) => $q
                ->whereLike('tomador_nome', "%{$busca}%")
                ->when(ctype_digit($busca), fn ($q) => $q
                    ->orWhere('numero_nfse', (int) $busca)
                    ->orWhere('numero_dps', (int) $busca))))
            ->latest('id')
            ->paginate($filtros['por_pagina'] ?? 15);

        return HistoricoEmissaoResource::collection($notas);
    }

    /**
     * Linha do tempo de uma nota, com a duração entre as etapas.
     */
    public function linhaDoTempo(NotaFiscal $notaFiscal): JsonResponse
    {
        $eventos = $notaFiscal->eventos()->get();
        $inicio = $eventos->first()?->ocorrido_em;
        $anterior = $inicio;

        foreach ($eventos as $evento) {
            $evento->desde_inicio_ms = (int) abs($inicio->diffInMilliseconds($evento->ocorrido_em));
            $evento->desde_anterior_ms = (int) abs($anterior->diffInMilliseconds($evento->ocorrido_em));
            $anterior = $evento->ocorrido_em;
        }

        return response()->json(['data' => [
            'nota' => new NotaFiscalResource($notaFiscal->load('empresa')),
            'duracao_total_ms' => $eventos->last()?->desde_inicio_ms,
            'eventos' => NotaFiscalEventoResource::collection($eventos),
        ]]);
    }

    /**
     * Log completo da emissão em texto puro, para download ou leitura no terminal.
     */
    public function log(NotaFiscal $notaFiscal): Response
    {
        $notaFiscal->load('empresa');
        $cabecalho = [
            "# Log de emissão - DPS {$notaFiscal->serie_dps}/{$notaFiscal->numero_dps}"
                .($notaFiscal->numero_nfse ? " - NFS-e nº {$notaFiscal->numero_nfse}" : ''),
            "# Prestador: {$notaFiscal->empresa->razao_social}",
            "# Tomador: {$notaFiscal->tomador_nome}",
            "# Status atual: {$notaFiscal->status->descricao()}",
            '# Documento fictício gerado em ambiente de simulação.',
            '',
        ];

        $linhas = $notaFiscal->eventos()->get()->map(fn (NotaFiscalEvento $e) => sprintf(
            '%s [%-7s] [%-9s] %-22s %s%s',
            $e->ocorrido_em->format('Y-m-d H:i:s.v'),
            strtoupper($e->situacao),
            $e->etapa->fase(),
            $e->etapa->value,
            $e->mensagem,
            $e->dados ? ' '.json_encode($e->dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '',
        ));

        return response(implode("\n", [...$cabecalho, ...$linhas])."\n", Response::HTTP_OK, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => "inline; filename=\"emissao_dps_{$notaFiscal->numero_dps}_nota_{$notaFiscal->id}.log\"",
        ]);
    }

    /**
     * Tempo médio entre a DPS recebida e a autorização, nas notas autorizadas mais recentes.
     */
    private function tempoMedioAutorizacao(): ?int
    {
        $eventos = NotaFiscalEvento::query()
            ->whereIn('etapa', [EtapaEmissao::DpsRecebida, EtapaEmissao::Autorizada])
            ->whereIn('nota_fiscal_id', NotaFiscalEvento::query()
                ->select('nota_fiscal_id')
                ->where('etapa', EtapaEmissao::Autorizada)
                ->latest('ocorrido_em')
                ->limit(self::AMOSTRA_TEMPO_MEDIO))
            ->get()
            ->groupBy('nota_fiscal_id');

        $duracoes = $eventos
            ->map(function ($eventosDaNota) {
                $porEtapa = $eventosDaNota->keyBy(fn ($e) => $e->etapa->value);
                $inicio = $porEtapa->get(EtapaEmissao::DpsRecebida->value)?->ocorrido_em;
                $fim = $porEtapa->get(EtapaEmissao::Autorizada->value)?->ocorrido_em;

                return $inicio && $fim ? abs($inicio->diffInMilliseconds($fim)) : null;
            })
            ->filter(fn ($d) => $d !== null);

        return $duracoes->isEmpty() ? null : (int) round($duracoes->avg());
    }
}
