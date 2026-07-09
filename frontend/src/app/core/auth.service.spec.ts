import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';

import { environment } from '../../environments/environment';
import { AuthService, LoginResponse } from './auth.service';

const TOKEN_KEY = 'leaseweb.admin.token';
const LOGIN_URL = `${environment.apiUrl}/api/auth/login`;

function token(expSeconds: number, extra: Record<string, unknown> = {}): string {
  const payload = btoa(JSON.stringify({ ...extra, exp: expSeconds }));

  return `header.${payload}.signature`;
}

function inSeconds(offset: number): number {
  return Math.floor(Date.now() / 1000) + offset;
}

describe('AuthService', () => {
  let service: AuthService;
  let httpMock: HttpTestingController;

  function createService(): void {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()],
    });
    service = TestBed.inject(AuthService);
    httpMock = TestBed.inject(HttpTestingController);
  }

  beforeEach(() => localStorage.clear());

  afterEach(() => {
    httpMock.verify();
    localStorage.clear();
  });

  it('posts the credentials, stores the token and exposes the session', () => {
    createService();
    const jwt = token(inSeconds(3600), { sub: 'admin@leaseweb.test' });
    let response: LoginResponse | undefined;

    service.login('admin@leaseweb.test', 'secret').subscribe((r) => (response = r));

    const req = httpMock.expectOne(LOGIN_URL);
    expect(req.request.method).toBe('POST');
    expect(req.request.body).toEqual({ email: 'admin@leaseweb.test', password: 'secret' });
    req.flush({ token: jwt, expiresIn: 3600, user: { email: 'admin@leaseweb.test', roles: ['ROLE_ADMIN'] } });

    expect(response?.token).toBe(jwt);
    expect(service.getToken()).toBe(jwt);
    expect(service.isLoggedIn()).toBe(true);
    expect(service.getUserEmail()).toBe('admin@leaseweb.test');
    expect(localStorage.getItem(TOKEN_KEY)).toBe(jwt);
  });

  it('reports no session when there is no token', () => {
    createService();

    expect(service.getToken()).toBeNull();
    expect(service.isLoggedIn()).toBe(false);
    expect(service.getUserEmail()).toBeNull();
  });

  it('treats an expired token as no session', () => {
    createService();

    service.setToken(token(inSeconds(-10)));

    expect(service.isLoggedIn()).toBe(false);
  });

  it('treats a malformed token as no session', () => {
    createService();

    service.setToken('not-a-jwt');

    expect(service.isLoggedIn()).toBe(false);
    expect(service.getUserEmail()).toBeNull();
  });

  it('restores a valid token from storage on start', () => {
    localStorage.setItem(TOKEN_KEY, token(inSeconds(3600), { sub: 'admin@leaseweb.test' }));
    createService();

    expect(service.isLoggedIn()).toBe(true);
    expect(service.getUserEmail()).toBe('admin@leaseweb.test');
  });

  it('ignores an expired token found in storage', () => {
    localStorage.setItem(TOKEN_KEY, token(inSeconds(-10)));
    createService();

    expect(service.getToken()).toBeNull();
    expect(service.isLoggedIn()).toBe(false);
  });

  it('clears the session on logout', () => {
    createService();
    service.setToken(token(inSeconds(3600)));

    service.logout();

    expect(service.getToken()).toBeNull();
    expect(localStorage.getItem(TOKEN_KEY)).toBeNull();
  });
});
