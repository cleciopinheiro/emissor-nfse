import { CurrencyPipe, DatePipe } from '@angular/common';
import { Component, DestroyRef, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { ApiService } from '../core/api.service';
import { mensagemDeErro } from '../core/erros';
import { Empresa, FiltrosNotas, NotaFiscal, Paginado } from '../core/models';
import { NotificacaoService } from '../core/notificacao.service';

/** Intervalo de consulta enquanto houver notas em processamento. */
const INTERVALO_ATUALIZACAO_MS = 2000;

@Component({
  selector: 'app-nota-lista',
  imports: [RouterLink, FormsModule, CurrencyPipe, DatePipe],
  templateUrl: './nota-lista.html',
})
export class NotaLista implements OnInit {
  protected readonly api = inject(ApiService);
  private readonly notificacao = inject(NotificacaoService);
  private temporizador?: ReturnType<typeof setTimeout>;
  private temporizadorBusca?: ReturnType<typeof setTimeout>;

  protected readonly empresas = signal<Empresa[]>([]);
  protected readonly pagina = signal<Paginado<NotaFiscal> | null>(null);
  protected readonly carregando = signal(true);
  protected readonly filtros: FiltrosNotas = { empresa_id: null, status: '', busca: '', page: 1 };

  protected readonly detalhe = signal<NotaFiscal | null>(null);
  protected readonly cancelando = signal<NotaFiscal | null>(null);
  protected readonly enviandoCancelamento = signal(false);
  protected motivoCancelamento = '';

  constructor() {
    inject(DestroyRef).onDestroy(() => clearTimeout(this.temporizador));
  }

  ngOnInit(): void {
    this.api.listarEmpresas().subscribe((empresas) => this.empresas.set(empresas));
    this.carregar();
  }

  protected filtrar(): void {
    this.filtros.page = 1;
    this.carregar();
  }

  protected buscar(): void {
    clearTimeout(this.temporizadorBusca);
    this.temporizadorBusca = setTimeout(() => this.filtrar(), 300);
  }

  protected irParaPagina(page: number): void {
    this.filtros.page = page;
    this.carregar();
  }

  protected abrirCancelamento(nota: NotaFiscal): void {
    this.motivoCancelamento = '';
    this.detalhe.set(null);
    this.cancelando.set(nota);
  }

  protected confirmarCancelamento(): void {
    const nota = this.cancelando();
    if (!nota) {
      return;
    }
    this.enviandoCancelamento.set(true);
    this.api.cancelarNota(nota.id, this.motivoCancelamento.trim()).subscribe({
      next: () => {
        this.enviandoCancelamento.set(false);
        this.cancelando.set(null);
        this.notificacao.sucesso(`NFS-e nº ${nota.numero_nfse} cancelada.`);
        this.carregar();
      },
      error: (erro) => {
        this.enviandoCancelamento.set(false);
        this.notificacao.erro(erro.error?.errors?.motivo?.[0] ?? mensagemDeErro(erro));
      },
    });
  }

  private carregar(): void {
    clearTimeout(this.temporizador);
    this.carregando.set(true);

    this.api.listarNotas(this.filtros).subscribe({
      next: (pagina) => {
        this.pagina.set(pagina);
        this.carregando.set(false);
        this.notificarMudancas(pagina.data);

        // Enquanto o emissor simulado processa alguma nota, a lista se atualiza sozinha.
        if (pagina.data.some((n) => n.status === 'processando')) {
          this.temporizador = setTimeout(() => this.carregar(), INTERVALO_ATUALIZACAO_MS);
        }
      },
      error: (erro) => {
        this.carregando.set(false);
        this.notificacao.erro(mensagemDeErro(erro));
      },
    });
  }

  private statusAnteriores = new Map<number, string>();

  /** Avisa quando uma nota que estava em processamento é autorizada ou rejeitada. */
  private notificarMudancas(notas: NotaFiscal[]): void {
    for (const nota of notas) {
      if (this.statusAnteriores.get(nota.id) === 'processando' && nota.status !== 'processando') {
        if (nota.status === 'autorizada') {
          this.notificacao.sucesso(`NFS-e nº ${nota.numero_nfse} autorizada.`);
        } else {
          this.notificacao.erro(`DPS nº ${nota.numero_dps} rejeitada: ${nota.motivo_rejeicao}`);
        }
      }
      this.statusAnteriores.set(nota.id, nota.status);
    }
  }
}
