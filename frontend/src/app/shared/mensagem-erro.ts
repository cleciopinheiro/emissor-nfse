import { AbstractControl } from '@angular/forms';

/**
 * Primeira mensagem de erro de um campo, exibida somente depois que ele foi tocado.
 * Erros vindos da API (HTTP 422) têm prioridade.
 */
export function mensagemErro(controle: AbstractControl | null): string | null {
  if (!controle || !controle.touched || !controle.errors) {
    return null;
  }
  const erros = controle.errors;
  if (erros['servidor']) return erros['servidor'];
  if (erros['documento']) return erros['documento'];
  if (erros['required']) return 'Campo obrigatório.';
  if (erros['email']) return 'Informe um e-mail válido.';
  if (erros['min']) return `Valor mínimo: ${erros['min'].min}.`;
  if (erros['max']) return `Valor máximo: ${erros['max'].max}.`;
  if (erros['minlength']) return `Mínimo de ${erros['minlength'].requiredLength} caracteres.`;
  if (erros['maxlength']) return `Máximo de ${erros['maxlength'].requiredLength} caracteres.`;
  return 'Valor inválido.';
}
