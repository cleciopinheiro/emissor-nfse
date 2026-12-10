import { AsyncPipe, CurrencyPipe } from '@angular/common';
import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { ApiService } from '../core/api.service';
import { limpar, validarCpfOuCnpj } from '../core/documento';
import { aplicarErrosDeValidacao, mensagemDeErro } from '../core/erros';
import { EmitirNotaPayload, Empresa } from '../core/models';
import { NotificacaoService } from '../core/notificacao.service';
import { MascaraDocumento } from '../shared/mascara-documento';
import { mensagemErro } from '../shared/mensagem-erro';

function hoje(): string {
  const agora = new Date();
  agora.setMinutes(agora.getMinutes() - agora.getTimezoneOffset());
  return agora.toISOString().slice(0, 10);
}

@Component({
  selector: 'app-nota-form',
  imports: [ReactiveFormsModule, RouterLink, AsyncPipe, CurrencyPipe, MascaraDocumento],
  templateUrl: './nota-form.html',
})
export class NotaForm implements OnInit {
  private readonly api = inject(ApiService);
  private readonly router = inject(Router);
  private readonly notificacao = inject(NotificacaoService);

  protected readonly opcoes$ = this.api.opcoes$;
  protected readonly empresas = signal<Empresa[]>([]);
  protected readonly enviando = signal(false);
  protected readonly erro = mensagemErro;
  protected readonly hoje = hoje();

  protected readonly form = inject(FormBuilder).group({
    empresa_id: [null as number | null, Validators.required],
    competencia: [this.hoje, Validators.required],
    tomador_documento: ['', [Validators.required, validarCpfOuCnpj]],
    tomador_nome: ['', [Validators.required, Validators.maxLength(150)]],
    tomador_email: ['', Validators.email],
    codigo_servico: ['', Validators.required],
    discriminacao: ['', [Validators.required, Validators.maxLength(2000)]],
    valor_servicos: [null as number | null, [Validators.required, Validators.min(0.01)]],
    iss_retido: [false],
  });

  private readonly valores = toSignal(this.form.valueChanges, { initialValue: this.form.value });

  protected readonly empresaSelecionada = computed(() =>
    this.empresas().find((e) => e.id === Number(this.valores().empresa_id)),
  );

  /**
   * Prévia dos valores com a mesma regra do backend (cálculo em centavos).
   * O valor oficial é sempre o calculado pela API.
   */
  protected readonly previa = computed(() => {
    const empresa = this.empresaSelecionada();
    const valorCentavos = Math.round((Number(this.valores().valor_servicos) || 0) * 100);
    const mei = empresa?.regime_tributario === 'mei';
    const aliquota = empresa && !mei ? empresa.aliquota_iss : 0;
    const issCentavos = Math.floor((valorCentavos * Math.round(aliquota * 100) + 5000) / 10000);
    const retido = !!this.valores().iss_retido;

    return {
      mei,
      aliquota,
      valorServicos: valorCentavos / 100,
      valorIss: issCentavos / 100,
      valorLiquido: (valorCentavos - (retido ? issCentavos : 0)) / 100,
    };
  });

  ngOnInit(): void {
    this.api.listarEmpresas().subscribe((empresas) => this.empresas.set(empresas));
  }

  protected emitir(): void {
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }

    const valores = this.form.getRawValue();
    const dados: EmitirNotaPayload = {
      ...valores,
      empresa_id: Number(valores.empresa_id),
      competencia: valores.competencia!,
      tomador_documento: limpar(valores.tomador_documento),
      tomador_nome: valores.tomador_nome!,
      tomador_email: valores.tomador_email || null,
      codigo_servico: valores.codigo_servico!,
      discriminacao: valores.discriminacao!,
      valor_servicos: Number(valores.valor_servicos),
      iss_retido: !!valores.iss_retido,
    };

    this.enviando.set(true);
    this.api.emitirNota(dados).subscribe({
      next: (nota) => {
        this.notificacao.info(`DPS nº ${nota.numero_dps} enviada. Aguardando autorização…`);
        this.router.navigate(['/notas-fiscais']);
      },
      error: (erro) => {
        this.enviando.set(false);
        if (!aplicarErrosDeValidacao(this.form, erro)) {
          this.notificacao.erro(mensagemDeErro(erro));
        }
      },
    });
  }
}
