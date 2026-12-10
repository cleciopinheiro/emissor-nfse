<?php

namespace App\Http\Controllers;

use App\Enums\EtapaEmissao;
use App\Enums\StatusNota;
use App\Http\Resources\NotaFiscalEventoResource;
use App\Http\Resources\NotaFiscalResource;
use App\Models\NotaFiscal;
use App\Models\NotaFiscalEvento;
use App\Support\SinalWorker;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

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
