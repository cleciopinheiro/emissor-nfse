<?php

namespace App\Http\Controllers;

use App\Enums\StatusNota;
use App\Http\Requests\CancelarNotaRequest;
use App\Http\Requests\EmitirNotaRequest;
use App\Http\Resources\NotaFiscalResource;
use App\Models\NotaFiscal;
use App\Services\DanfsePdf;
use App\Services\EmissaoNotaService;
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
        $filtros = $request->validate([
            'empresa_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::enum(StatusNota::class)],
            'busca' => ['nullable', 'string', 'max:100'],
            'por_pagina' => ['nullable', 'integer', 'between:5,100'],
        ]);

        $notas = NotaFiscal::query()
            ->with('empresa')
            ->when($filtros['empresa_id'] ?? null, fn ($q, $id) => $q->where('empresa_id', $id))
            ->when($filtros['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filtros['busca'] ?? null, fn ($q, $busca) => $q->where(fn ($q) => $q
                ->whereLike('tomador_nome', "%{$busca}%")
                ->when(ctype_digit($busca), fn ($q) => $q->orWhere('numero_nfse', (int) $busca))))
            ->latest('id')
            ->paginate($filtros['por_pagina'] ?? 10);

        return NotaFiscalResource::collection($notas);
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
