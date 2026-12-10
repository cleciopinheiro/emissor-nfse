import { HttpErrorResponse } from '@angular/common/http';
import { FormGroup } from '@angular/forms';

/** Extrai a mensagem principal de um erro da API Laravel. */
export function mensagemDeErro(erro: unknown): string {
  if (erro instanceof HttpErrorResponse) {
    if (erro.status === 0) {
      return 'Não foi possível conectar à API. Verifique se os containers estão rodando.';
    }
    return erro.error?.message ?? `Erro inesperado (HTTP ${erro.status}).`;
  }
  return 'Erro inesperado.';
}

/**
 * Copia os erros de validação (HTTP 422) do Laravel para os campos do formulário,
 * para que apareçam junto de cada campo.
 */
export function aplicarErrosDeValidacao(form: FormGroup, erro: unknown): boolean {
  if (!(erro instanceof HttpErrorResponse) || erro.status !== 422) {
    return false;
  }

  const erros: Record<string, string[]> = erro.error?.errors ?? {};
  for (const [campo, mensagens] of Object.entries(erros)) {
    const controle = form.get(campo);
    controle?.setErrors({ servidor: mensagens[0] });
    controle?.markAsTouched();
  }
  return true;
}
