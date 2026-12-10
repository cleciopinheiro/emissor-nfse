import { Routes } from '@angular/router';

export const routes: Routes = [
  { path: '', pathMatch: 'full', redirectTo: 'notas-fiscais' },
  {
    path: 'empresas',
    title: 'Empresas · Emissor NFS-e',
    loadComponent: () => import('./empresas/empresa-lista').then((m) => m.EmpresaLista),
  },
  {
    path: 'empresas/nova',
    title: 'Nova empresa · Emissor NFS-e',
    loadComponent: () => import('./empresas/empresa-form').then((m) => m.EmpresaForm),
  },
  {
    path: 'empresas/:id',
    title: 'Editar empresa · Emissor NFS-e',
    loadComponent: () => import('./empresas/empresa-form').then((m) => m.EmpresaForm),
  },
  {
    path: 'notas-fiscais',
    title: 'Notas fiscais · Emissor NFS-e',
    loadComponent: () => import('./notas/nota-lista').then((m) => m.NotaLista),
  },
  {
    path: 'notas-fiscais/emitir',
    title: 'Emitir NFS-e · Emissor NFS-e',
    loadComponent: () => import('./notas/nota-form').then((m) => m.NotaForm),
  },
  {
    path: 'monitoramento',
    title: 'Monitoramento · Emissor NFS-e',
    loadComponent: () => import('./monitoramento/monitoramento').then((m) => m.Monitoramento),
  },
  {
    path: 'monitoramento/historico',
    title: 'Histórico de emissões · Emissor NFS-e',
    loadComponent: () => import('./monitoramento/historico').then((m) => m.Historico),
  },
  { path: '**', redirectTo: 'notas-fiscais' },
];
