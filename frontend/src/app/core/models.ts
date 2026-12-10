export type RegimeTributario = 'mei' | 'simples_nacional' | 'lucro_presumido' | 'lucro_real';
export type StatusNota = 'processando' | 'autorizada' | 'rejeitada' | 'cancelada';

export interface Empresa {
  id: number;
  cnpj: string;
  cnpj_formatado: string;
  razao_social: string;
  nome_fantasia: string | null;
  inscricao_municipal: string;
  email: string;
  telefone: string | null;
  endereco: string | null;
  codigo_municipio: string;
  municipio: string;
  regime_tributario: RegimeTributario;
  regime_tributario_descricao: string;
  aliquota_iss: number;
  notas_count?: number;
}

export type EmpresaPayload = Omit<
  Empresa,
  'id' | 'cnpj_formatado' | 'municipio' | 'regime_tributario_descricao' | 'notas_count'
>;

export type TipoDocumento = 'pdf' | 'xml';

/** Fases do fluxo de emissão, na ordem em que acontecem. */
export type FaseFluxo = 'api' | 'fila' | 'worker' | 'emissor' | 'resultado';

export interface EventoNota {
  id: number;
  nota_fiscal_id: number;
  etapa: string;
  etapa_descricao: string;
  fase: FaseFluxo;
  situacao: 'sucesso' | 'erro' | 'info';
  mensagem: string;
  dados: Record<string, unknown> | null;
  ocorrido_em: string;
  desde_anterior_ms?: number;
  desde_inicio_ms?: number;
  nota?: {
    id: number;
    numero_dps: number;
    numero_nfse: number | null;
    status: StatusNota;
    tomador_nome: string;
    empresa: string;
  };
}

export interface PainelMonitoramento {
  worker: { online: boolean; ultimo_sinal: string | null };
  fila: { pendentes: number; falhas: number };
  notas: { processando: number; hoje: Record<StatusNota, number> };
  taxa_rejeicao_hoje: number | null;
  tempo_medio_autorizacao_ms: number | null;
  eventos: EventoNota[];
}

export interface LinhaDoTempo {
  nota: NotaFiscal;
  duracao_total_ms: number | null;
  eventos: EventoNota[];
}

export interface ResumoNotas {
  total: number;
  por_status: Record<StatusNota, number>;
  valor_autorizado: number;
  iss_autorizado: number;
}

export interface NotaFiscal {
  id: number;
  empresa: { id: number; razao_social: string; nome_fantasia: string | null; cnpj_formatado: string };
  serie_dps: string;
  numero_dps: number;
  numero_nfse: number | null;
  codigo_verificacao: string | null;
  chave_acesso: string | null;
  status: StatusNota;
  status_descricao: string;
  codigo_rejeicao: string | null;
  motivo_rejeicao: string | null;
  motivo_cancelamento: string | null;
  competencia: string;
  data_emissao: string;
  data_autorizacao: string | null;
  data_cancelamento: string | null;
  tomador: { documento: string; documento_formatado: string; nome: string; email: string | null };
  codigo_servico: string;
  descricao_servico: string;
  discriminacao: string;
  valor_servicos: number;
  aliquota_iss: number;
  valor_iss: number;
  iss_retido: boolean;
  valor_liquido: number;
}

export interface EmitirNotaPayload {
  empresa_id: number;
  competencia: string;
  tomador_documento: string;
  tomador_nome: string;
  tomador_email: string | null;
  codigo_servico: string;
  discriminacao: string;
  valor_servicos: number;
  iss_retido: boolean;
}

export interface FiltrosNotas {
  empresa_id?: number | null;
  status?: StatusNota | '';
  busca?: string;
  page?: number;
}

/** Nota fiscal com o resumo do log de emissão. */
export interface HistoricoEmissao extends NotaFiscal {
  processo: { eventos: number; inicio: string | null; fim: string | null; duracao_ms: number | null };
}

export interface FiltrosHistorico {
  empresa_id?: number | null;
  status?: StatusNota | '';
  busca?: string;
  data_inicio?: string;
  data_fim?: string;
  page?: number;
}

export interface Paginado<T> {
  data: T[];
  meta: { current_page: number; last_page: number; total: number; per_page: number };
}

export interface Opcoes {
  municipios: { codigo: string; nome: string }[];
  regimes_tributarios: { valor: RegimeTributario; descricao: string }[];
  servicos: { codigo: string; descricao: string }[];
}
