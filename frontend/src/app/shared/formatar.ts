import { EventoNota } from '../core/models';
import { NomeIcone } from './icone';

/** Duração legível: "320 ms" abaixo de 1 segundo, "1,2 s" a partir disso. */
export function formatarDuracao(ms: number | null | undefined): string {
  if (ms === null || ms === undefined) {
    return '—';
  }
  return ms < 1000
    ? `${ms} ms`
    : `${(ms / 1000).toLocaleString('pt-BR', { minimumFractionDigits: 1, maximumFractionDigits: 1 })} s`;
}

export function iconeEvento(evento: EventoNota): NomeIcone {
  return evento.situacao === 'erro' ? 'alerta' : evento.situacao === 'info' ? 'atividade' : 'concluido';
}
