import { Component, input } from '@angular/core';

export type NomeIcone =
  | 'pdf'
  | 'xml'
  | 'olho'
  | 'atualizar'
  | 'mais'
  | 'fechar'
  | 'busca'
  | 'vazio'
  | 'cancelar';

/** Ícones SVG em linha (traço no estilo Lucide), sem dependência externa. */
@Component({
  selector: 'app-icone',
  host: { class: 'icone', 'aria-hidden': 'true' },
  template: `
    <svg viewBox="0 0 24 24" [attr.width]="tamanho()" [attr.height]="tamanho()" fill="none"
      stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      @switch (nome()) {
        @case ('pdf') {
          <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" />
          <path d="M14 2v4a2 2 0 0 0 2 2h4" /><path d="M16 13H8" /><path d="M16 17H8" /><path d="M10 9H8" />
        }
        @case ('xml') {
          <polyline points="16 18 22 12 16 6" /><polyline points="8 6 2 12 8 18" />
        }
        @case ('olho') {
          <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" /><circle cx="12" cy="12" r="3" />
        }
        @case ('atualizar') {
          <path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8" /><path d="M21 3v5h-5" />
          <path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16" /><path d="M8 16H3v5" />
        }
        @case ('mais') {
          <path d="M5 12h14" /><path d="M12 5v14" />
        }
        @case ('fechar') {
          <path d="M18 6 6 18" /><path d="m6 6 12 12" />
        }
        @case ('busca') {
          <circle cx="11" cy="11" r="8" /><path d="m21 21-4.3-4.3" />
        }
        @case ('vazio') {
          <polyline points="22 12 16 12 14 15 10 15 8 12 2 12" />
          <path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z" />
        }
        @case ('cancelar') {
          <circle cx="12" cy="12" r="10" /><path d="m4.9 4.9 14.2 14.2" />
        }
      }
    </svg>
  `,
  styles: `:host { display: inline-flex; flex-shrink: 0; }`,
})
export class Icone {
  readonly nome = input.required<NomeIcone>();
  readonly tamanho = input(16);
}
