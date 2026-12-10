<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\NotaFiscal;
use App\Support\Documento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_popula_dados_de_demonstracao_uma_unica_vez(): void
    {
        $this->seed();
        $this->seed(); // segunda execução não duplica dados

        $this->assertSame(4, Empresa::count());
        $this->assertSame(13, NotaFiscal::count());
        $this->assertSame(1, NotaFiscal::where('status', 'rejeitada')->count());
        $this->assertSame(1, NotaFiscal::where('status', 'cancelada')->count());
        $this->assertTrue(Empresa::all()->every(fn ($e) => Documento::cnpjValido($e->cnpj)));
        $this->assertDatabaseHas('empresas', ['cnpj' => '12ABC34501DE35']);
    }
}
