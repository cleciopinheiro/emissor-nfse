<?php

use App\Http\Controllers\EmpresaController;
use App\Http\Controllers\OpcoesController;
use Illuminate\Support\Facades\Route;

Route::get('opcoes', OpcoesController::class);

Route::apiResource('empresas', EmpresaController::class);
