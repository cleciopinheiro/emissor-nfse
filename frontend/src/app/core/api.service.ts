import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { map, Observable, shareReplay } from 'rxjs';
import {
  EmitirNotaPayload,
  Empresa,
  EmpresaPayload,
  FiltrosNotas,
  NotaFiscal,
  Opcoes,
  Paginado,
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
    let params = new HttpParams();
    for (const [chave, valor] of Object.entries(filtros)) {
      if (valor !== null && valor !== undefined && valor !== '') {
        params = params.set(chave, String(valor));
      }
    }
    return this.http.get<Paginado<NotaFiscal>>(`${API}/notas-fiscais`, { params });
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

  urlDocumento(nota: NotaFiscal, tipo: 'pdf' | 'xml'): string {
    return `${API}/notas-fiscais/${nota.id}/${tipo}`;
  }
}
