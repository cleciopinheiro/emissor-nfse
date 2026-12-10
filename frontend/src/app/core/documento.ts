import { AbstractControl, ValidationErrors, ValidatorFn } from '@angular/forms';

/**
 * Validação de CPF e CNPJ no navegador (mesma regra do backend),
 * incluindo o CNPJ alfanumérico em vigor a partir de julho/2026.
 */

export function limpar(valor: string | null | undefined): string {
  return (valor ?? '').toUpperCase().replace(/[^0-9A-Z]/g, '');
}

function moduloOnze(valor: string, pesos: number[]): number {
  const soma = pesos.reduce((total, peso, i) => total + (valor.charCodeAt(i) - 48) * peso, 0);
  const resto = soma % 11;
  return resto < 2 ? 0 : 11 - resto;
}

export function cnpjValido(valor: string): boolean {
  const cnpj = limpar(valor);
  if (!/^[0-9A-Z]{12}[0-9]{2}$/.test(cnpj) || /^(.)\1+$/.test(cnpj)) {
    return false;
  }
  const dv1 = moduloOnze(cnpj, [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]);
  const dv2 = moduloOnze(cnpj, [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]);
  return cnpj.endsWith(`${dv1}${dv2}`);
}

export function cpfValido(valor: string): boolean {
  const cpf = limpar(valor);
  if (!/^\d{11}$/.test(cpf) || /^(\d)\1+$/.test(cpf)) {
    return false;
  }
  for (let posicao = 9; posicao < 11; posicao++) {
    let soma = 0;
    for (let i = 0; i < posicao; i++) {
      soma += Number(cpf[i]) * (posicao + 1 - i);
    }
    if (Number(cpf[posicao]) !== ((soma * 10) % 11) % 10) {
      return false;
    }
  }
  return true;
}

/** Aplica uma máscara progressiva, em que "#" representa um caractere do valor. */
function aplicarMascara(valor: string, mascara: string): string {
  let resultado = '';
  let i = 0;
  for (const simbolo of mascara) {
    if (i >= valor.length) {
      break;
    }
    resultado += simbolo === '#' ? valor[i++] : simbolo;
  }
  return resultado;
}

export function formatarCnpj(valor: string): string {
  return aplicarMascara(limpar(valor).slice(0, 14), '##.###.###/####-##');
}

/** Usa a máscara de CPF até 11 dígitos numéricos e a de CNPJ a partir daí (ou se houver letras). */
export function formatarCpfOuCnpj(valor: string): string {
  const v = limpar(valor);
  return v.length <= 11 && /^\d*$/.test(v) ? aplicarMascara(v, '###.###.###-##') : formatarCnpj(v);
}

export const validarCnpj: ValidatorFn = (controle: AbstractControl): ValidationErrors | null =>
  !controle.value || cnpjValido(controle.value) ? null : { documento: 'CNPJ inválido.' };

export const validarCpfOuCnpj: ValidatorFn = (controle: AbstractControl): ValidationErrors | null => {
  if (!controle.value) {
    return null;
  }
  const valor = limpar(controle.value);
  const valido = valor.length === 11 ? cpfValido(valor) : cnpjValido(valor);
  return valido ? null : { documento: 'CPF ou CNPJ inválido.' };
};
