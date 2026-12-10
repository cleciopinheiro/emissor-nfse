<?php

use App\Http\Controllers\EmpresaController;
use App\Http\Controllers\MonitoramentoController;
use App\Http\Controllers\NotaFiscalController;
use App\Http\Controllers\OpcoesController;
use Illuminate\Support\Facades\Route;

Route::get('opcoes', OpcoesController::class);
Route::get('monitoramento', [MonitoramentoController::class, 'painel']);
Route::get('monitoramento/historico', [MonitoramentoController::class, 'historico']);

Route::apiResource('empresas', EmpresaController::class);

// Antes do apiResource, para "resumo" não ser interpretado como {notaFiscal}.
Route::get('notas-fiscais/resumo', [NotaFiscalController::class, 'resumo']);
Route::apiResource('notas-fiscais', NotaFiscalController::class)
    ->only(['index', 'store', 'show'])
    ->parameters(['notas-fiscais' => 'notaFiscal']);
Route::controller(NotaFiscalController::class)->prefix('notas-fiscais/{notaFiscal}')->group(function () {
    Route::post('cancelar', 'cancelar');
    Route::get('pdf', 'pdf');
    Route::get('xml', 'xml');
});
Route::get('notas-fiscais/{notaFiscal}/eventos', [MonitoramentoController::class, 'linhaDoTempo']);
Route::get('notas-fiscais/{notaFiscal}/eventos/log', [MonitoramentoController::class, 'log']);
