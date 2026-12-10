import { DatePipe } from '@angular/common';
import { Component, input } from '@angular/core';
import { EventoNota } from '../core/models';
import { formatarDuracao, iconeEvento } from './formatar';
import { Icone } from './icone';

/** Linha do tempo vertical com as etapas da emissão de uma nota. */
@Component({
  selector: 'app-linha-do-tempo',
  imports: [DatePipe, Icone],
  template: `
    @if (eventos().length) {
      <ol class="linha-tempo">
        @for (evento of eventos(); track evento.id) {
          <li class="{{ evento.situacao }}">
            <span class="marcador"><app-icone [nome]="icone(evento)" [tamanho]="14" /></span>
            <div class="evento">
              <div class="linha-topo">
                <strong>{{ evento.etapa_descricao }}</strong>
                <span class="fase-tag">{{ evento.fase }}</span>
                <time>{{ evento.ocorrido_em | date: 'dd/MM HH:mm:ss.SSS' }}</time>
              </div>
              <p>{{ evento.mensagem }}</p>
              @if (evento.desde_anterior_ms) {
                <span class="delta">+{{ duracao(evento.desde_anterior_ms) }}</span>
              }
            </div>
          </li>
        }
        @if (processando()) {
          <li class="aguardando">
            <span class="marcador"><span class="girando"></span></span>
            <div class="evento"><p class="suave">Aguardando a próxima etapa…</p></div>
          </li>
        }
      </ol>
    } @else {
      <p class="sem-eventos">
        Esta nota foi emitida antes do monitoramento existir, por isso não tem etapas registradas.
      </p>
    }
  `,
  styleUrl: './linha-do-tempo.scss',
})
export class LinhaDoTempoEventos {
  readonly eventos = input.required<EventoNota[]>();
  readonly processando = input(false);

  protected readonly duracao = formatarDuracao;
  protected readonly icone = iconeEvento;
}
