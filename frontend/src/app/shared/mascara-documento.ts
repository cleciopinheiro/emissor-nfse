import { Directive, HostListener, inject, input } from '@angular/core';
import { NgControl } from '@angular/forms';
import { formatarCnpj, formatarCpfOuCnpj } from '../core/documento';

/** Formata CPF/CNPJ enquanto o usuário digita. Aceita letras no CNPJ alfanumérico. */
@Directive({ selector: 'input[appMascaraDocumento]' })
export class MascaraDocumento {
  readonly appMascaraDocumento = input<'cnpj' | 'cpf-cnpj'>('cpf-cnpj');
  private readonly controle = inject(NgControl);

  @HostListener('input', ['$event'])
  aoDigitar(evento: Event): void {
    const valor = (evento.target as HTMLInputElement).value;
    const formatado =
      this.appMascaraDocumento() === 'cnpj' ? formatarCnpj(valor) : formatarCpfOuCnpj(valor);
    this.controle.control?.setValue(formatado, { emitEvent: true });
  }
}
