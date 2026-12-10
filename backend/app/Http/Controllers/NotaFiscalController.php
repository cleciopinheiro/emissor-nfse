<?php

namespace App\Http\Controllers;

use App\Enums\StatusNota;
use App\Http\Requests\CancelarNotaRequest;
use App\Http\Requests\EmitirNotaRequest;
use App\Http\Resources\NotaFiscalResource;
use App\Models\NotaFiscal;
use App\Services\DanfsePdf;
use App\Services\EmissaoNotaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class NotaFiscalController extends Controller
{
    public function __construct(private readonly EmissaoNotaService $emissao) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filtros = $this->validarFiltros($request);

        $notas = $this->consultaFiltrada($filtros)
            ->with('empresa')
            ->when($filtros['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->latest('id')
            ->paginate($filtros['por_pagina'] ?? 10);

        return NotaFiscalResource::collection($notas);
    }

    /**
     * Totais por status e valores autorizados, respeitando os filtros de empresa e busca.
     * O filtro de status é ignorado de propósito: o resumo mostra a distribuição entre eles.
     */
    public function resumo(Request $request): JsonResponse
    {
        $filtros = $this->validarFiltros($request);

        $porStatus = $this->consultaFiltrada($filtros)
            ->selectRaw('status, count(*) as quantidade, sum(valor_servicos) as valor, sum(valor_iss) as iss')
            ->groupBy('status')
            ->get()
            ->keyBy(fn ($linha) => $linha->status->value);

        $autorizadas = $porStatus->get(StatusNota::Autorizada->value);

        return response()->json(['data' => [
            'total' => (int) $porStatus->sum('quantidade'),
            'por_status' => collect(StatusNota::cases())->mapWithKeys(fn (StatusNota $s) => [
                $s->value => (int) ($porStatus->get($s->value)?->quantidade ?? 0),
            ]),
            'valor_autorizado' => round((float) ($autorizadas?->valor ?? 0), 2),
            'iss_autorizado' => round((float) ($autorizadas?->iss ?? 0), 2),
        ]]);
    }

    private function validarFiltros(Request $request): array
    {
        return $request->validate([
            'empresa_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::enum(StatusNota::class)],
            'busca' => ['nullable', 'string', 'max:100'],
            'por_pagina' => ['nullable', 'integer', 'between:5,100'],
        ]);
    }

    private function consultaFiltrada(array $filtros): Builder
    {
        return NotaFiscal::query()
            ->when($filtros['empresa_id'] ?? null, fn ($q, $id) => $q->where('empresa_id', $id))
            ->when($filtros['busca'] ?? null, fn ($q, $busca) => $q->where(fn ($q) => $q
                ->whereLike('tomador_nome', "%{$busca}%")
                ->when(ctype_digit($busca), fn ($q) => $q->orWhere('numero_nfse', (int) $busca))));
    }

    public function store(EmitirNotaRequest $request): JsonResponse
    {
        $nota = $this->emissao->emitir($request->validated());

        // 202 Accepted: a nota foi recebida e será processada de forma assíncrona.
        return (new NotaFiscalResource($nota->fresh('empresa')))
            ->response()
            ->setStatusCode(Response::HTTP_ACCEPTED);
    }

    public function show(NotaFiscal $notaFiscal): NotaFiscalResource
    {
        return new NotaFiscalResource($notaFiscal->load('empresa'));
    }

    public function cancelar(CancelarNotaRequest $request, NotaFiscal $notaFiscal): NotaFiscalResource
    {
        abort_unless(
            $notaFiscal->status === StatusNota::Autorizada,
            Response::HTTP_CONFLICT,
            'Somente notas autorizadas podem ser canceladas.'
        );

        $this->emissao->cancelar($notaFiscal, $request->validated('motivo'));

        return new NotaFiscalResource($notaFiscal->load('empresa'));
    }

    public function pdf(NotaFiscal $notaFiscal, DanfsePdf $danfse): Response
    {
        $this->garantirDocumento($notaFiscal);

        return response($danfse->gerar($notaFiscal), Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$danfse->nomeArquivo($notaFiscal, 'pdf').'"',
        ]);
    }

    public function xml(NotaFiscal $notaFiscal, DanfsePdf $danfse): Response
    {
        $this->garantirDocumento($notaFiscal);

        return response($notaFiscal->xml, Response::HTTP_OK, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$danfse->nomeArquivo($notaFiscal, 'xml').'"',
        ]);
    }

    private function garantirDocumento(NotaFiscal $nota): void
    {
        abort_unless(
            $nota->status->possuiDocumento(),
            Response::HTTP_CONFLICT,
            'A nota ainda não foi autorizada, por isso não possui documento para download.'
        );
    }
}
