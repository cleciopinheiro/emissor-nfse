import { Injectable, signal } from '@angular/core';

export interface Notificacao {
  id: number;
  tipo: 'sucesso' | 'erro' | 'info';
  mensagem: string;
}

@Injectable({ providedIn: 'root' })
export class NotificacaoService {
  private proximoId = 1;
  readonly itens = signal<Notificacao[]>([]);

  sucesso(mensagem: string): void {
    this.adicionar('sucesso', mensagem);
  }

  erro(mensagem: string): void {
    this.adicionar('erro', mensagem);
  }

  info(mensagem: string): void {
    this.adicionar('info', mensagem);
  }

  remover(id: number): void {
    this.itens.update((lista) => lista.filter((n) => n.id !== id));
  }

  private adicionar(tipo: Notificacao['tipo'], mensagem: string): void {
    const id = this.proximoId++;
    this.itens.update((lista) => [...lista, { id, tipo, mensagem }]);
    setTimeout(() => this.remover(id), 5000);
  }
}
