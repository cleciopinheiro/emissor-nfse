<?php

namespace App\Providers;

use App\Support\SinalWorker;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // A cada volta do worker (inclusive ocioso), atualiza o "sinal de vida" usado no monitoramento.
        Queue::looping(fn () => SinalWorker::registrar());
    }
}
