<?php

namespace Database\Seeders;

use App\Models\Empresa;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Idempotente: o entrypoint do Docker executa o seeder a cada inicialização.
        if (Empresa::exists()) {
            $this->command?->info('Banco já possui dados, seeders ignorados.');

            return;
        }

        $this->call([
            EmpresaSeeder::class,
            NotaFiscalSeeder::class,
        ]);
    }
}
