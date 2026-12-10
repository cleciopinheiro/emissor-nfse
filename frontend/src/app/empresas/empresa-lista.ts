import { Component, inject, OnInit, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { ApiService } from '../core/api.service';
import { mensagemDeErro } from '../core/erros';
import { Empresa } from '../core/models';
import { NotificacaoService } from '../core/notificacao.service';

@Component({
  selector: 'app-empresa-lista',
  imports: [RouterLink],
  templateUrl: './empresa-lista.html',
})
export class EmpresaLista implements OnInit {
  private readonly api = inject(ApiService);
  private readonly notificacao = inject(NotificacaoService);
  private temporizadorBusca?: ReturnType<typeof setTimeout>;

  protected readonly empresas = signal<Empresa[]>([]);
  protected readonly carregando = signal(true);

  ngOnInit(): void {
    this.carregar();
  }

  protected buscar(termo: string): void {
    clearTimeout(this.temporizadorBusca);
    this.temporizadorBusca = setTimeout(() => this.carregar(termo), 300);
  }

  protected excluir(empresa: Empresa): void {
    if (!confirm(`Excluir a empresa "${empresa.razao_social}"?`)) {
      return;
    }
    this.api.excluirEmpresa(empresa.id).subscribe({
      next: () => {
        this.empresas.update((lista) => lista.filter((e) => e.id !== empresa.id));
        this.notificacao.sucesso('Empresa excluída.');
      },
      error: (erro) => this.notificacao.erro(mensagemDeErro(erro)),
    });
  }

  private carregar(busca = ''): void {
    this.carregando.set(true);
    this.api.listarEmpresas(busca).subscribe({
      next: (empresas) => {
        this.empresas.set(empresas);
        this.carregando.set(false);
      },
      error: (erro) => {
        this.carregando.set(false);
        this.notificacao.erro(mensagemDeErro(erro));
      },
    });
  }
}
