import { DatePipe } from '@angular/common';
import { Component, DestroyRef, effect, inject, input, OnInit, signal, untracked } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink, RouterLinkActive } from '@angular/router';
import { ApiService } from '../core/api.service';
import { mensagemDeErro } from '../core/erros';
import { Empresa, FiltrosHistorico, HistoricoEmissao, LinhaDoTempo, Paginado, StatusNota } from '../core/models';
import { NotificacaoService } from '../core/notificacao.service';
import { formatarDuracao } from '../shared/formatar';
import { Icone } from '../shared/icone';
import { LinhaDoTempoEventos } from '../shared/linha-do-tempo';

type Visao = 'linha' | 'log';

const INTERVALO_LOG_MS = 1500;

/** Histórico de emissões: lista todas as notas e abre o log completo de cada uma. */
@Component({
  selector: 'app-historico',
  imports: [DatePipe, FormsModule, RouterLink, RouterLinkActive, Icone, LinhaDoTempoEventos],
  templateUrl: './historico.html',
  styleUrl: './historico.scss',
})
export class Historico implements OnInit {
  private readonly api = inject(ApiService);
  private readonly router = inject(Router);
  private readonly notificacao = inject(NotificacaoService);
  private temporizadorBusca?: ReturnType<typeof setTimeout>;
  private temporizadorLog?: ReturnType<typeof setTimeout>;

  /** Query param ?nota=ID: abre direto o log dessa nota (atalho vindo da tela de notas). */
  readonly nota = input<string>();

  protected readonly status: { valor: StatusNota; rotulo: string }[] = [
    { valor: 'processando', rotulo: 'Processando' },
    { valor: 'autorizada', rotulo: 'Autorizada' },
    { valor: 'rejeitada', rotulo: 'Rejeitada' },
    { valor: 'cancelada', rotulo: 'Cancelada' },
  ];

  protected filtros: FiltrosHistorico = { empresa_id: null, status: '', busca: '', data_inicio: '', data_fim: '', page: 1 };
  protected readonly empresas = signal<Empresa[]>([]);
  protected readonly pagina = signal<Paginado<HistoricoEmissao> | null>(null);
  protected readonly carregando = signal(true);

  protected readonly aberta = signal<LinhaDoTempo | null>(null);
  protected readonly logTexto = signal<string>('');
  protected readonly visao = signal<Visao>('linha');
  protected readonly copiado = signal(false);

  protected readonly duracao = formatarDuracao;

  constructor() {
    const destroy = inject(DestroyRef);
    destroy.onDestroy(() => {
      clearTimeout(this.temporizadorBusca);
      clearTimeout(this.temporizadorLog);
    });

    effect(() => {
      const id = Number(this.nota());
      untracked(() => (id ? this.carregarLog(id) : this.fecharPainel(false)));
    });
  }

  ngOnInit(): void {
    this.api.listarEmpresas().subscribe((empresas) => this.empresas.set(empresas));
    this.carregar();
  }

  protected get possuiFiltros(): boolean {
    const f = this.filtros;
    return !!(f.empresa_id || f.status || f.busca || f.data_inicio || f.data_fim);
  }

  protected filtrar(): void {
    this.filtros.page = 1;
    this.carregar();
  }

  protected buscar(): void {
    clearTimeout(this.temporizadorBusca);
    this.temporizadorBusca = setTimeout(() => this.filtrar(), 350);
  }

  protected limparFiltros(): void {
    this.filtros = { empresa_id: null, status: '', busca: '', data_inicio: '', data_fim: '', page: 1 };
    this.carregar();
  }

  protected irParaPagina(pagina: number): void {
    this.filtros.page = pagina;
    this.carregar();
  }

  /** Abre o log pela URL, para que o link possa ser compartilhado e o botão voltar funcione. */
  protected abrir(nota: HistoricoEmissao): void {
    this.router.navigate([], { queryParams: { nota: nota.id }, queryParamsHandling: 'merge' });
  }

  protected fecharPainel(navegar = true): void {
    clearTimeout(this.temporizadorLog);
    this.aberta.set(null);
    this.logTexto.set('');
    this.copiado.set(false);
    if (navegar) {
      this.router.navigate([], { queryParams: { nota: null }, queryParamsHandling: 'merge' });
    }
  }

  protected copiarLog(): void {
    navigator.clipboard.writeText(this.logTexto()).then(() => {
      this.copiado.set(true);
      setTimeout(() => this.copiado.set(false), 2000);
    });
  }

  protected baixarLog(): void {
    const linha = this.aberta();
    if (linha) {
      this.api.baixarLogEmissao(linha.nota, this.logTexto());
    }
  }

  private carregar(): void {
    this.carregando.set(true);
    this.api.historicoEmissoes(this.filtros).subscribe({
      next: (pagina) => {
        this.pagina.set(pagina);
        this.carregando.set(false);
      },
      error: (erro) => {
        this.carregando.set(false);
        this.notificacao.erro(mensagemDeErro(erro));
      },
    });
  }

  /** Carrega a linha do tempo e o log em texto; enquanto a nota processa, continua atualizando. */
  private carregarLog(id: number): void {
    clearTimeout(this.temporizadorLog);
    this.api.linhaDoTempo(id).subscribe({
      next: (linha) => {
        this.aberta.set(linha);
        this.api.logEmissao(id).subscribe((texto) => this.logTexto.set(texto));

        if (linha.nota.status === 'processando') {
          this.temporizadorLog = setTimeout(() => this.carregarLog(id), INTERVALO_LOG_MS);
        } else if (this.pagina()?.data.some((n) => n.id === id && n.status === 'processando')) {
          this.carregar(); // a nota terminou: atualiza a lista
        }
      },
      error: (erro) => {
        this.notificacao.erro(mensagemDeErro(erro));
        this.fecharPainel();
      },
    });
  }
}
