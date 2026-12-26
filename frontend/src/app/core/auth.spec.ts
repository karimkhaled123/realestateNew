import { HttpClient, provideHttpClient, withInterceptors } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { Router, provideRouter } from '@angular/router';
import { Auth, authInterceptor } from './auth';

const settle = () => new Promise((resolve) => setTimeout(resolve));

describe('Auth', () => {
  let backend: HttpTestingController;

  beforeEach(() => {
    Object.defineProperty(navigator, 'locks', {
      configurable: true,
      value: { request: (_name: string, work: () => unknown) => work() },
    });
    TestBed.configureTestingModule({
      providers: [
        provideRouter([]),
        provideHttpClient(withInterceptors([authInterceptor])),
        provideHttpClientTesting(),
      ],
    });
    backend = TestBed.inject(HttpTestingController);
  });
  afterEach(() => backend.verify());

  it('gets one new token for several expired requests, then repeats them', async () => {
    const auth = TestBed.inject(Auth);
    auth.token.set('old');
    const done: unknown[] = [];
    for (const path of ['a', 'b']) {
      TestBed.inject(HttpClient)
        .get(`/api/admin/${path}`)
        .subscribe((value) => done.push(value));
    }
    for (const path of ['a', 'b']) {
      backend.expectOne(`/api/admin/${path}`).flush(null, { status: 401, statusText: 'Expired' });
    }
    backend.expectOne('/api/auth/refresh').flush({ access_token: 'new', name: 'Admin' });
    await settle();

    for (const path of ['a', 'b']) {
      const retry = backend.expectOne(`/api/admin/${path}`);
      expect(retry.request.headers.get('Authorization')).toBe('Bearer new');
      retry.flush(path);
    }
    expect(done).toEqual(['a', 'b']);
  });

  it('sends the person to sign in when the login has ended', async () => {
    const navigate = vi.spyOn(TestBed.inject(Router), 'navigateByUrl').mockResolvedValue(true);
    TestBed.inject(HttpClient)
      .get('/api/admin/a')
      .subscribe({ error: () => undefined });
    backend.expectOne('/api/admin/a').flush(null, { status: 401, statusText: 'Expired' });
    backend.expectOne('/api/auth/refresh').flush(null, { status: 401, statusText: 'Ended' });
    await settle();

    expect(navigate).toHaveBeenCalledWith('/admin/login');
  });

  it('never sends the token to public addresses', () => {
    TestBed.inject(Auth).token.set('secret');
    TestBed.inject(HttpClient).get('/api/search').subscribe();
    expect(backend.expectOne('/api/search').request.headers.has('Authorization')).toBe(false);
  });
});
