import {
  HttpClient,
  HttpErrorResponse,
  HttpHeaders,
  HttpInterceptorFn,
} from '@angular/common/http';
import { Service, inject, signal } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { catchError, firstValueFrom, from, switchMap, throwError } from 'rxjs';

interface Tokens {
  access_token: string;
  name: string;
}

/**
 * The access token is kept only in memory, never in localStorage, so it disappears with the page.
 * A cookie that scripts cannot read is used to get a new one.
 */
@Service()
export class Auth {
  private readonly http = inject(HttpClient);
  // Proves to the server that the request came from this site and not from another one
  private readonly options = { headers: new HttpHeaders({ 'X-App-Request': '1' }) };
  private pending: Promise<boolean> | null = null;

  readonly token = signal<string | null>(null);
  readonly name = signal('');

  async login(email: string, password: string): Promise<void> {
    this.accept(
      await firstValueFrom(
        this.http.post<Tokens>('/api/auth/login', { email, password }, this.options),
      ),
    );
  }

  refresh(): Promise<boolean> {
    this.pending ??= this.requestRefresh().finally(() => (this.pending = null));
    return this.pending;
  }

  async logout(): Promise<void> {
    await firstValueFrom(this.http.post('/api/auth/logout', null, this.options));
    this.token.set(null);
  }

  private async requestRefresh(): Promise<boolean> {
    // Each refresh token works once, so tabs take turns.
    return navigator.locks.request('auth-refresh', async () => {
      try {
        this.accept(
          await firstValueFrom(this.http.post<Tokens>('/api/auth/refresh', null, this.options)),
        );
        return true;
      } catch (error) {
        this.token.set(null);
        if (error instanceof HttpErrorResponse && error.status === 401) {
          return false;
        }
        throw error;
      }
    });
  }

  private accept(tokens: Tokens): void {
    this.token.set(tokens.access_token);
    this.name.set(tokens.name);
  }
}

export const authInterceptor: HttpInterceptorFn = (request, next) => {
  if (!request.url.startsWith('/api/admin/')) {
    return next(request);
  }
  const auth = inject(Auth);
  const router = inject(Router);
  const send = () =>
    next(request.clone({ setHeaders: { Authorization: `Bearer ${auth.token() ?? ''}` } }));

  return send().pipe(
    catchError((error: unknown) => {
      if (!(error instanceof HttpErrorResponse) || error.status !== 401) {
        return throwError(() => error);
      }
      return from(auth.refresh()).pipe(
        switchMap((signedIn) => {
          if (signedIn) {
            return send();
          }
          void router.navigateByUrl('/admin/login');
          return throwError(() => error);
        }),
      );
    }),
  );
};

export const signedInGuard: CanActivateFn = async () => {
  const auth = inject(Auth);
  const router = inject(Router);
  const signedIn = auth.token() !== null || (await auth.refresh().catch(() => false));
  return signedIn || router.parseUrl('/admin/login');
};
