<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * "Sinal de vida" do worker da fila, para o monitoramento saber se ele está rodando.
 */
final class SinalWorker
{
    private const CHAVE = 'monitoramento:worker:ultimo_sinal';

    /** Intervalo mínimo entre gravações, para não escrever no cache a cada segundo. */
    private const INTERVALO_SEGUNDOS = 5;

    /** Sem sinal por mais tempo que isso, o worker é considerado parado. */
    public const LIMITE_SEGUNDOS = 20;

    private static int $ultimaGravacao = 0;

    public static function registrar(): void
    {
        if (time() - self::$ultimaGravacao < self::INTERVALO_SEGUNDOS) {
            return;
        }

        self::$ultimaGravacao = time();
        Cache::put(self::CHAVE, now()->toIso8601String(), now()->addMinutes(5));
    }

    public static function ultimoSinal(): ?Carbon
    {
        $valor = Cache::get(self::CHAVE);

        return $valor ? Carbon::parse($valor) : null;
    }

    public static function online(): bool
    {
        $ultimo = self::ultimoSinal();

        return $ultimo !== null && $ultimo->diffInSeconds(now()) <= self::LIMITE_SEGUNDOS;
    }
}
