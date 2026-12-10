<?php

use App\Http\Controllers\EmpresaController;
use App\Http\Controllers\NotaFiscalController;
use App\Http\Controllers\OpcoesController;
use Illuminate\Support\Facades\Route;

Route::get('opcoes', OpcoesController::class);

Route::apiResource('empresas', EmpresaController::class);

Route::apiResource('notas-fiscais', NotaFiscalController::class)
    ->only(['index', 'store', 'show'])
    ->parameters(['notas-fiscais' => 'notaFiscal']);
Route::post('notas-fiscais/{notaFiscal}/cancelar', [NotaFiscalController::class, 'cancelar']);
