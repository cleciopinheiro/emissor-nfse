import { Component, inject, input, OnInit, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { AsyncPipe } from '@angular/common';
import { ApiService } from '../core/api.service';
import { formatarCnpj, limpar, validarCnpj } from '../core/documento';
import { aplicarErrosDeValidacao, mensagemDeErro } from '../core/erros';
import { EmpresaPayload } from '../core/models';
import { NotificacaoService } from '../core/notificacao.service';
import { MascaraDocumento } from '../shared/mascara-documento';
import { mensagemErro } from '../shared/mensagem-erro';

@Component({
  selector: 'app-empresa-form',
  imports: [ReactiveFormsModule, RouterLink, AsyncPipe, MascaraDocumento],
  templateUrl: './empresa-form.html',
})
export class EmpresaForm implements OnInit {
  private readonly api = inject(ApiService);
  private readonly router = inject(Router);
  private readonly notificacao = inject(NotificacaoService);

  /** Parâmetro de rota (:id), preenchido por withComponentInputBinding. */
  readonly id = input<string>();

  protected readonly opcoes$ = this.api.opcoes$;
  protected readonly salvando = signal(false);
  protected readonly erro = mensagemErro;

  protected readonly form = inject(FormBuilder).nonNullable.group({
    cnpj: ['', [Validators.required, validarCnpj]],
    razao_social: ['', [Validators.required, Validators.maxLength(150)]],
    nome_fantasia: ['', Validators.maxLength(150)],
    inscricao_municipal: ['', [Validators.required, Validators.maxLength(20)]],
    email: ['', [Validators.required, Validators.email]],
    telefone: [''],
    endereco: ['', Validators.maxLength(200)],
    codigo_municipio: ['', Validators.required],
    regime_tributario: ['simples_nacional', Validators.required],
    aliquota_iss: [2, [Validators.required, Validators.min(2), Validators.max(5)]],
  });

  get edicao(): boolean {
    return !!this.id();
  }

  ngOnInit(): void {
    const id = this.id();
    if (id) {
      this.api.buscarEmpresa(Number(id)).subscribe({
        next: (empresa) =>
          this.form.patchValue({
            ...empresa,
            cnpj: formatarCnpj(empresa.cnpj),
            nome_fantasia: empresa.nome_fantasia ?? '',
            telefone: empresa.telefone ?? '',
            endereco: empresa.endereco ?? '',
          }),
        error: (erro) => {
          this.notificacao.erro(mensagemDeErro(erro));
          this.router.navigate(['/empresas']);
        },
      });
    }
  }

  protected salvar(): void {
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }

    const valores = this.form.getRawValue();
    const dados = { ...valores, cnpj: limpar(valores.cnpj) } as EmpresaPayload;

    this.salvando.set(true);
    this.api.salvarEmpresa(dados, this.id() ? Number(this.id()) : undefined).subscribe({
      next: () => {
        this.notificacao.sucesso(this.edicao ? 'Empresa atualizada.' : 'Empresa cadastrada.');
        this.router.navigate(['/empresas']);
      },
      error: (erro) => {
        this.salvando.set(false);
        if (!aplicarErrosDeValidacao(this.form, erro)) {
          this.notificacao.erro(mensagemDeErro(erro));
        }
      },
    });
  }
}
