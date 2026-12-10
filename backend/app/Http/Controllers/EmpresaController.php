<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmpresaRequest;
use App\Http\Resources\EmpresaResource;
use App\Models\Empresa;
use App\Support\Documento;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class EmpresaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $empresas = Empresa::query()
            ->withCount('notasFiscais')
            ->when($request->filled('busca'), function ($query) use ($request) {
                $busca = $request->string('busca')->trim();
                $query->where(fn ($q) => $q
                    ->whereLike('razao_social', "%{$busca}%")
                    ->orWhereLike('nome_fantasia', "%{$busca}%")
                    ->orWhereLike('cnpj', '%'.Documento::limpar($busca).'%'));
            })
            ->orderBy('razao_social')
            ->get();

        return EmpresaResource::collection($empresas);
    }

    public function store(EmpresaRequest $request): EmpresaResource
    {
        return new EmpresaResource(Empresa::create($request->validated()));
    }

    public function show(Empresa $empresa): EmpresaResource
    {
        return new EmpresaResource($empresa->loadCount('notasFiscais'));
    }

    public function update(EmpresaRequest $request, Empresa $empresa): EmpresaResource
    {
        $empresa->update($request->validated());

        return new EmpresaResource($empresa);
    }

    public function destroy(Empresa $empresa): Response
    {
        abort_if(
            $empresa->notasFiscais()->exists(),
            Response::HTTP_CONFLICT,
            'Não é possível excluir uma empresa que já possui notas fiscais.'
        );

        $empresa->delete();

        return response()->noContent();
    }
}
