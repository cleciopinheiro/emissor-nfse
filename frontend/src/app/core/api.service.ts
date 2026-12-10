import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { map, Observable, shareReplay } from 'rxjs';
import {
  EmitirNotaPayload,
  Empresa,
  EmpresaPayload,
  FiltrosHistorico,
  FiltrosNotas,
  HistoricoEmissao,
  LinhaDoTempo,
  NotaFiscal,
  PainelMonitoramento,
  Opcoes,
  Paginado,
  ResumoNotas,
  TipoDocumento,
} from './models';

const API = '/api';

@Injectable({ providedIn: 'root' })
export class ApiService {
  private readonly http = inject(HttpClient);

  /** Listas auxiliares raramente mudam: uma única requisição por sessão. */
  readonly opcoes$: Observable<Opcoes> = this.http
    .get<Opcoes>(`${API}/opcoes`)
    .pipe(shareReplay({ bufferSize: 1, refCount: false }));

  // Empresas

  listarEmpresas(busca = ''): Observable<Empresa[]> {
    const params = busca ? new HttpParams().set('busca', busca) : undefined;
    return this.http.get<{ data: Empresa[] }>(`${API}/empresas`, { params }).pipe(map((r) => r.data));
  }

  buscarEmpresa(id: number): Observable<Empresa> {
    return this.http.get<{ data: Empresa }>(`${API}/empresas/${id}`).pipe(map((r) => r.data));
  }

  salvarEmpresa(dados: EmpresaPayload, id?: number): Observable<Empresa> {
    const requisicao = id
      ? this.http.put<{ data: Empresa }>(`${API}/empresas/${id}`, dados)
      : this.http.post<{ data: Empresa }>(`${API}/empresas`, dados);
    return requisicao.pipe(map((r) => r.data));
  }

  excluirEmpresa(id: number): Observable<void> {
    return this.http.delete<void>(`${API}/empresas/${id}`);
  }

  // Notas fiscais

  listarNotas(filtros: FiltrosNotas): Observable<Paginado<NotaFiscal>> {
    return this.http.get<Paginado<NotaFiscal>>(`${API}/notas-fiscais`, {
      params: this.parametros(filtros),
    });
  }

  emitirNota(dados: EmitirNotaPayload): Observable<NotaFiscal> {
    return this.http
      .post<{ data: NotaFiscal }>(`${API}/notas-fiscais`, dados)
      .pipe(map((r) => r.data));
  }

  cancelarNota(id: number, motivo: string): Observable<NotaFiscal> {
    return this.http
      .post<{ data: NotaFiscal }>(`${API}/notas-fiscais/${id}/cancelar`, { motivo })
      .pipe(map((r) => r.data));
  }

  // Monitoramento

  painelMonitoramento(): Observable<PainelMonitoramento> {
    return this.http
      .get<{ data: PainelMonitoramento }>(`${API}/monitoramento`)
      .pipe(map((r) => r.data));
  }

  historicoEmissoes(filtros: FiltrosHistorico): Observable<Paginado<HistoricoEmissao>> {
    return this.http.get<Paginado<HistoricoEmissao>>(`${API}/monitoramento/historico`, {
      params: this.parametros(filtros),
    });
  }

  /** Log completo da emissão em texto puro (uma linha por etapa). */
  logEmissao(notaId: number): Observable<string> {
    return this.http.get(`${API}/notas-fiscais/${notaId}/eventos/log`, { responseType: 'text' });
  }

  baixarLogEmissao(nota: NotaFiscal, conteudo: string): void {
    salvarArquivo(new Blob([conteudo], { type: 'text/plain;charset=utf-8' }), `emissao_dps_${nota.numero_dps}_nota_${nota.id}.log`);
  }

  linhaDoTempo(notaId: number): Observable<LinhaDoTempo> {
    return this.http
      .get<{ data: LinhaDoTempo }>(`${API}/notas-fiscais/${notaId}/eventos`)
      .pipe(map((r) => r.data));
  }

  resumoNotas(filtros: FiltrosNotas): Observable<ResumoNotas> {
    const { empresa_id, busca } = filtros;
    return this.http
      .get<{ data: ResumoNotas }>(`${API}/notas-fiscais/resumo`, {
        params: this.parametros({ empresa_id, busca }),
      })
      .pipe(map((r) => r.data));
  }

  /**
   * Baixa o PDF ou XML pela API (em vez de um link direto), para que a tela possa
   * mostrar o carregamento e tratar erros. O nome do arquivo vem do Content-Disposition.
   */
  baixarDocumento(nota: NotaFiscal, tipo: TipoDocumento): Observable<void> {
    return this.http
      .get(`${API}/notas-fiscais/${nota.id}/${tipo}`, { responseType: 'blob', observe: 'response' })
      .pipe(
        map((resposta) => {
          const disposicao = resposta.headers.get('Content-Disposition') ?? '';
          const nome = /filename="?([^";]+)"?/.exec(disposicao)?.[1] ?? `NFSe_${nota.numero_nfse}.${tipo}`;
          salvarArquivo(resposta.body!, nome);
        }),
      );
  }

  private parametros(valores: object): HttpParams {
    let params = new HttpParams();
    for (const [chave, valor] of Object.entries(valores)) {
      if (valor !== null && valor !== undefined && valor !== '') {
        params = params.set(chave, String(valor));
      }
    }
    return params;
  }
}

function salvarArquivo(conteudo: Blob, nome: string): void {
  const url = URL.createObjectURL(conteudo);
  const link = document.createElement('a');
  link.href = url;
  link.download = nome;
  link.click();
  setTimeout(() => URL.revokeObjectURL(url), 1000);
}
