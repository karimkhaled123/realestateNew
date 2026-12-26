import { inject } from '@angular/core';
import { CanMatchFn, Routes, UrlSegment } from '@angular/router';
import { signedInGuard } from './core/auth';
import { I18n } from './core/i18n';

const setLanguage: CanMatchFn = (_route, segments: UrlSegment[]) => {
  const lang = segments[0]?.path;
  if (lang !== 'en' && lang !== 'ar') {
    return false;
  }
  inject(I18n).lang.set(lang);
  return true;
};

const notFound = () => import('./pages/not-found').then((m) => m.NotFound);

export const routes: Routes = [
  { path: '', pathMatch: 'full', redirectTo: 'en' },
  {
    path: 'admin',
    children: [
      { path: 'login', loadComponent: () => import('./admin/login').then((m) => m.Login) },
      {
        path: '',
        canActivate: [signedInGuard],
        loadComponent: () => import('./admin/admin-layout').then((m) => m.AdminLayout),
        children: [
          { path: '', pathMatch: 'full', redirectTo: 'shops' },
          {
            path: 'shops',
            loadComponent: () => import('./admin/shop-list').then((m) => m.ShopList),
          },
          {
            path: 'shops/:id',
            loadComponent: () => import('./admin/shop-edit').then((m) => m.ShopEdit),
          },
          { path: 'inbox', loadComponent: () => import('./admin/inbox').then((m) => m.Inbox) },
        ],
      },
    ],
  },
  {
    path: ':lang',
    canMatch: [setLanguage],
    loadComponent: () => import('./pages/layout').then((m) => m.Layout),
    children: [
      {
        path: '',
        pathMatch: 'full',
        loadComponent: () => import('./pages/search').then((m) => m.Search),
      },
      { path: 'shops/:slug', loadComponent: () => import('./pages/shop').then((m) => m.ShopPage) },
      ...['privacy', 'terms', 'contact'].map((page) => ({
        path: page,
        data: { page },
        loadComponent: () => import('./pages/content').then((m) => m.ContentPage),
      })),
      { path: '**', loadComponent: notFound },
    ],
  },
  { path: '**', loadComponent: notFound },
];
