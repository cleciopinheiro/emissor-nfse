import { CurrencyPipe, DatePipe } from '@angular/common';
import { Component, DestroyRef, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { forkJoin } from 'rxjs';
import { ApiService } from '../core/api.service';
import { mensagemDeErro } from '../core/erros';
import {
  Empresa,
  FiltrosNotas,
  NotaFiscal,
  Paginado,
  ResumoNotas,
  StatusNota,
  TipoDocumento,
} from '../core/models';
import { NotificacaoService } from '../core/notificacao.service';
import { Icone } from '../shared/icone';

/** Intervalo de consulta enquanto houver notas em processamento. */
const INTERVALO_ATUALIZACAO_MS = 2000;

interface CartaoStatus {
  status: StatusNota;
  rotulo: string;
}

@Component({
  selector: 'app-nota-lista',
  imports: [RouterLink, FormsModule, CurrencyPipe, DatePipe, Icone],
  templateUrl: './nota-lista.html',
  styleUrl: './nota-lista.scss',
})
export class NotaLista implements OnInit {
  private readonly api = inject(ApiService);
  private readonly notificacao = inject(NotificacaoService);
  private temporizador?: ReturnType<typeof setTimeout>;
  private temporizadorBusca?: ReturnType<typeof setTimeout>;
  private readonly statusAnteriores = new Map<number, StatusNota>();

  protected readonly cartoesStatus: CartaoStatus[] = [
    { status: 'autorizada', rotulo: 'Autorizadas' },
    { status: 'processando', rotulo: 'Processando' },
    { status: 'rejeitada', rotulo: 'Rejeitadas' },
    { status: 'cancelada', rotulo: 'Canceladas' },
  ];
  protected readonly linhasEsqueleto = Array.from({ length: 6 }, (_, i) => i);

  protected readonly empresas = signal<Empresa[]>([]);
  protected readonly pagina = signal<Paginado<NotaFiscal> | null>(null);
  protected readonly resumo = signal<ResumoNotas | null>(null);
  protected readonly atualizando = signal(false);
  protected readonly filtros: FiltrosNotas = { empresa_id: null, status: '', busca: '', page: 1 };

  /** Downloads em andamento, no formato "idDaNota:tipo". */
  protected readonly baixando = signal<ReadonlySet<string>>(new Set());

  protected readonly detalhe = signal<NotaFiscal | null>(null);
  protected readonly cancelando = signal<NotaFiscal | null>(null);
  protected readonly enviandoCancelamento = signal(false);
  protected motivoCancelamento = '';

  constructor() {
    inject(DestroyRef).onDestroy(() => {
      clearTimeout(this.temporizador);
      clearTimeout(this.temporizadorBusca);
    });
  }

  ngOnInit(): void {
    this.api.listarEmpresas().subscribe((empresas) => this.empresas.set(empresas));
    this.carregar();
  }

  get possuiFiltros(): boolean {
    return !!(this.filtros.empresa_id || this.filtros.status || this.filtros.busca);
  }

  protected filtrar(): void {
    this.filtros.page = 1;
    this.carregar();
  }

  protected buscar(): void {
    clearTimeout(this.temporizadorBusca);
    this.temporizadorBusca = setTimeout(() => this.filtrar(), 300);
  }

  /** Os cartões de status funcionam como filtro: clicar de novo remove o filtro. */
  protected alternarStatus(status: StatusNota): void {
    this.filtros.status = this.filtros.status === status ? '' : status;
    this.filtrar();
  }

  protected limparFiltros(): void {
    Object.assign(this.filtros, { empresa_id: null, status: '', busca: '' });
    this.filtrar();
  }

  protected irParaPagina(page: number): void {
    this.filtros.page = page;
    this.carregar();
  }

  protected atualizar(): void {
    this.carregar();
  }

  protected possuiDocumento(nota: NotaFiscal): boolean {
    return nota.status === 'autorizada' || nota.status === 'cancelada';
  }

  protected estaBaixando(nota: NotaFiscal, tipo: TipoDocumento): boolean {
    return this.baixando().has(`${nota.id}:${tipo}`);
  }

  protected baixar(nota: NotaFiscal, tipo: TipoDocumento, evento?: Event): void {
    evento?.stopPropagation();
    const chave = `${nota.id}:${tipo}`;
    if (this.baixando().has(chave)) {
      return;
    }

    this.baixando.update((atual) => new Set(atual).add(chave));
    const concluir = () =>
      this.baixando.update((atual) => {
        const proximo = new Set(atual);
        proximo.delete(chave);
        return proximo;
      });

    this.api.baixarDocumento(nota, tipo).subscribe({
      next: concluir,
      error: (erro) => {
        concluir();
        this.notificacao.erro(mensagemDeErro(erro));
      },
    });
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
    this.atualizando.set(true);

    forkJoin({
      pagina: this.api.listarNotas(this.filtros),
      resumo: this.api.resumoNotas(this.filtros),
    }).subscribe({
      next: ({ pagina, resumo }) => {
        this.pagina.set(pagina);
        this.resumo.set(resumo);
        this.atualizando.set(false);
        this.notificarMudancas(pagina.data);

        // Enquanto o emissor simulado processa alguma nota, a tela se atualiza sozinha.
        if (resumo.por_status.processando > 0) {
          this.temporizador = setTimeout(() => this.carregar(), INTERVALO_ATUALIZACAO_MS);
        }
      },
      error: (erro) => {
        this.atualizando.set(false);
        this.notificacao.erro(mensagemDeErro(erro));
      },
    });
  }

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
