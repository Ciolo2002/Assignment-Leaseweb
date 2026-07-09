import { HttpClient, provideHttpClient, withInterceptors } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { Router } from '@angular/router';

import { environment } from '../../environments/environment';
import { authInterceptor } from './auth.interceptor';
import { AuthService } from './auth.service';

const API_URL = `${environment.apiUrl}/api/servers`;
const LOGIN_URL = `${environment.apiUrl}/api/auth/login`;

describe('authInterceptor', () => {
  const authMock = { getToken: jest.fn(), setToken: jest.fn(), logout: jest.fn() };
  const routerMock = { navigate: jest.fn() };
  let http: HttpClient;
  let httpMock: HttpTestingController;

  beforeEach(() => {
    jest.clearAllMocks();
    TestBed.configureTestingModule({
      providers: [
        provideHttpClient(withInterceptors([authInterceptor])),
        provideHttpClientTesting(),
        { provide: AuthService, useValue: authMock },
        { provide: Router, useValue: routerMock },
      ],
    });
    http = TestBed.inject(HttpClient);
    httpMock = TestBed.inject(HttpTestingController);
  });

  afterEach(() => httpMock.verify());

  it('attaches the bearer token to API requests', () => {
    authMock.getToken.mockReturnValue('tok123');

    http.get(API_URL).subscribe();

    const req = httpMock.expectOne(API_URL);
    expect(req.request.headers.get('Authorization')).toBe('Bearer tok123');
    req.flush({});
  });

  it('does not attach a token to the login request', () => {
    authMock.getToken.mockReturnValue('tok123');

    http.post(LOGIN_URL, {}).subscribe();

    const req = httpMock.expectOne(LOGIN_URL);
    expect(req.request.headers.has('Authorization')).toBe(false);
    req.flush({});
  });

  it('does not attach a token to non-API requests', () => {
    authMock.getToken.mockReturnValue('tok123');

    http.get('https://cdn.example.com/logo.svg').subscribe();

    const req = httpMock.expectOne('https://cdn.example.com/logo.svg');
    expect(req.request.headers.has('Authorization')).toBe(false);
    req.flush({});
  });

  it('stores a refreshed token from the X-New-Token response header', () => {
    authMock.getToken.mockReturnValue('tok123');

    http.get(API_URL).subscribe();

    httpMock.expectOne(API_URL).flush({}, { headers: { 'X-New-Token': 'fresh-token' } });
    expect(authMock.setToken).toHaveBeenCalledWith('fresh-token');
  });

  it('logs out and redirects on a 401', () => {
    authMock.getToken.mockReturnValue('tok123');

    http.get(API_URL).subscribe({ error: () => undefined });

    httpMock.expectOne(API_URL).flush({ error: 'unauthorized' }, { status: 401, statusText: 'Unauthorized' });
    expect(authMock.logout).toHaveBeenCalledTimes(1);
    expect(routerMock.navigate).toHaveBeenCalledWith(['/login']);
  });

  it('does not log out on a 401 returned by the login request', () => {
    authMock.getToken.mockReturnValue(null);

    http.post(LOGIN_URL, {}).subscribe({ error: () => undefined });

    httpMock.expectOne(LOGIN_URL).flush({ error: 'invalid_credentials' }, { status: 401, statusText: 'Unauthorized' });
    expect(authMock.logout).not.toHaveBeenCalled();
    expect(routerMock.navigate).not.toHaveBeenCalled();
  });
});
