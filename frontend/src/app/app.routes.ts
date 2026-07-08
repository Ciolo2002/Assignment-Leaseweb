import { Routes } from '@angular/router';

import { authGuard, loginGuard, rootRedirectGuard } from './core/auth.guard';

export const routes: Routes = [
  {
    path: '',
    pathMatch: 'full',
    canActivate: [rootRedirectGuard],
    children: [],
  },
  {
    path: 'login',
    canActivate: [loginGuard],
    loadComponent: () => import('./features/login/login').then((m) => m.Login),
  },
  {
    path: 'admin',
    canActivate: [authGuard],
    loadComponent: () => import('./features/admin/admin').then((m) => m.Admin),
    children: [
      { path: '', pathMatch: 'full', redirectTo: 'api-keys' },
      {
        path: 'api-keys',
        loadComponent: () => import('./features/api-keys/api-keys').then((m) => m.ApiKeys),
      },
      {
        path: 'servers',
        loadComponent: () => import('./features/servers/servers').then((m) => m.Servers),
      },
    ],
  },
  { path: '**', redirectTo: '' },
];