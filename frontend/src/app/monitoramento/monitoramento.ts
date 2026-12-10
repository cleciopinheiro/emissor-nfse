import { CurrencyPipe, DatePipe, DecimalPipe } from '@angular/common';
import { Component, computed, DestroyRef, inject, OnInit, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { Observable, of } from 'rxjs';
import { ApiService } from '../core/api.service';
import { mensagemDeErro } from '../core/erros';
import {
  Empresa,
  EventoNota,
  FaseFluxo,
  LinhaDoTempo,
  PainelMonitoramento,
} from '../core/models';
import { NotificacaoService } from '../core/notificacao.service';
import { Icone, NomeIcone } from '../shared/icone';

const INTERVALO_ATUALIZACAO_MS = 1500;

type EstadoFase = 'pendente' | 'ativa' | 'concluida' | 'erro';

interface Fase {
  id: FaseFluxo;
  titulo: string;
  descricao: string;
  icone: NomeIcone;
}

@Component({
  selector: 'app-monitoramento',
  imports: [CurrencyPipe, DatePipe, DecimalPipe, RouterLink, Icone],
  templateUrl: './monitoramento.html',
  styleUrl: './monitoramento.scss',
})
export class Monitoramento implements OnInit {
  private readonly api = inject(ApiService);
  private readonly notificacao = inject(NotificacaoService);
  private temporizador?: ReturnType<typeof setTimeout>;
  private empresas: Empresa[] = [];

  protected readonly fases: Fase[] = [
    { id: 'api', titulo: 'API', descricao: 'Recebe e valida a DPS e reserva o número', icone: 'globo' },
    { id: 'fila', titulo: 'Fila', descricao: 'Aguarda um worker disponível', icone: 'camadas' },
    { id: 'worker', titulo: 'Worker', descricao: 'Executa o job de processamento', icone: 'cpu' },
    { id: 'emissor', titulo: 'Emissor', descricao: 'Valida regras, numera a NFS-e e gera o XML', icone: 'predio' },
    { id: 'resultado', titulo: 'Resultado', descricao: 'Autorizada, rejeitada ou cancelada', icone: 'concluido' },
  ];

  protected readonly painel = signal<PainelMonitoramento | null>(null);
  protected readonly linhaDoTempo = signal<LinhaDoTempo | null>(null);
  protected readonly notaSelecionada = signal<number | null>(null);
  /** Quando ligado, a linha do tempo acompanha sempre a nota com o evento mais recente. */
  protected readonly seguirMaisRecente = signal(true);
  protected readonly simulando = signal(false);

  protected readonly eventosLinha = computed(() => this.linhaDoTempo()?.eventos ?? []);

  /** Estado de cada fase do diagrama para a nota selecionada. */
  protected readonly estadoFases = computed<Record<FaseFluxo, EstadoFase>>(() => {
    const estados: Record<FaseFluxo, EstadoFase> = {
      api: 'pendente', fila: 'pendente', worker: 'pendente', emissor: 'pendente', resultado: 'pendente',
    };
    const eventos = this.eventosLinha();
    const ultimo = eventos.at(-1);
    if (!ultimo) {
      return estados;
    }

    for (const evento of eventos) {
      estados[evento.fase] = evento.situacao === 'erro' ? 'erro' : 'concluida';
    }
    if (this.linhaDoTempo()?.nota.status === 'processando' && ultimo.fase !== 'resultado') {
      // A fase do último evento ainda está em andamento.
      estados[ultimo.fase] = 'ativa';
    }
    return estados;
  });

  constructor() {
    inject(DestroyRef).onDestroy(() => clearTimeout(this.temporizador));
  }

  ngOnInit(): void {
    this.api.listarEmpresas().subscribe((empresas) => (this.empresas = empresas));
    this.atualizar();
  }

  protected selecionarNota(notaId: number): void {
    this.seguirMaisRecente.set(false);
    this.notaSelecionada.set(notaId);
    this.atualizar();
  }

  protected alternarSeguir(): void {
    this.seguirMaisRecente.update((v) => !v);
    this.atualizar();
  }

  /** Emite uma nota fictícia para acompanhar o processo ao vivo. */
  protected simular(rejeitar: boolean): void {
    const empresa = this.empresas[Math.floor(Math.random() * this.empresas.length)];
    if (!empresa) {
      this.notificacao.erro('Cadastre uma empresa antes de simular uma emissão.');
      return;
    }

    this.simulando.set(true);
    this.api
      .emitirNota({
        empresa_id: empresa.id,
        competencia: new Date().toISOString().slice(0, 10),
        tomador_documento: '52998224725',
        tomador_nome: 'Tomador Simulado (Monitoramento)',
        tomador_email: null,
        codigo_servico: '17.19',
        discriminacao: 'Nota emitida pela página de monitoramento para demonstrar o fluxo.',
        valor_servicos: rejeitar ? 150000 : Math.round(Math.random() * 500000) / 100 + 100,
        iss_retido: false,
      })
      .subscribe({
        next: (nota) => {
          this.simulando.set(false);
          this.seguirMaisRecente.set(true);
          this.notaSelecionada.set(nota.id);
          this.atualizar();
        },
        error: (erro) => {
          this.simulando.set(false);
          this.notificacao.erro(mensagemDeErro(erro));
        },
      });
  }

  protected formatarDuracao(ms: number | null | undefined): string {
    if (ms === null || ms === undefined) {
      return '—';
    }
    return ms < 1000 ? `${ms} ms` : `${(ms / 1000).toLocaleString('pt-BR', { minimumFractionDigits: 1, maximumFractionDigits: 1 })} s`;
  }

  protected iconeEvento(evento: EventoNota): NomeIcone {
    return evento.situacao === 'erro' ? 'alerta' : evento.situacao === 'info' ? 'atividade' : 'concluido';
  }

  private atualizar(): void {
    clearTimeout(this.temporizador);

    this.api.painelMonitoramento().subscribe({
      next: (painel) => {
        this.painel.set(painel);

        if (this.seguirMaisRecente() && painel.eventos.length) {
          this.notaSelecionada.set(painel.eventos[0].nota_fiscal_id);
        }

        const id = this.notaSelecionada();
        const linha$: Observable<LinhaDoTempo | null> = id ? this.api.linhaDoTempo(id) : of(null);
        linha$.subscribe({
          next: (linha) => this.linhaDoTempo.set(linha),
          complete: () => this.agendar(),
          error: () => this.agendar(),
        });
      },
      error: () => this.agendar(),
    });
  }

  private agendar(): void {
    clearTimeout(this.temporizador);
    this.temporizador = setTimeout(() => this.atualizar(), INTERVALO_ATUALIZACAO_MS);
  }
}
