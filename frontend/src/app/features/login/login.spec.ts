import { TestBed } from '@angular/core/testing';
import { Router } from '@angular/router';
import { of, throwError } from 'rxjs';

import { AuthService } from '../../core/auth.service';
import { Login } from './login';

describe('Login', () => {
  const authMock = { login: jest.fn() };
  const routerMock = { navigate: jest.fn() };

  async function createComponent(): Promise<any> {
    await TestBed.configureTestingModule({
      imports: [Login],
      providers: [
        { provide: AuthService, useValue: authMock },
        { provide: Router, useValue: routerMock },
      ],
    }).compileComponents();

    return TestBed.createComponent(Login).componentInstance;
  }

  beforeEach(() => jest.clearAllMocks());

  it('does not submit when the form is invalid', async () => {
    const c = await createComponent();

    c.submit();

    expect(authMock.login).not.toHaveBeenCalled();
    expect(c.form.touched).toBe(true);
  });

  it('navigates to the admin area on success', async () => {
    authMock.login.mockReturnValue(of({ token: 't', expiresIn: 3600, user: { email: 'a@b.com', roles: [] } }));
    const c = await createComponent();
    c.form.setValue({ email: 'a@b.com', password: 'secret' });

    c.submit();

    expect(authMock.login).toHaveBeenCalledWith('a@b.com', 'secret');
    expect(routerMock.navigate).toHaveBeenCalledWith(['/admin']);
  });

  it('shows a generic message on invalid credentials (401)', async () => {
    authMock.login.mockReturnValue(throwError(() => ({ status: 401 })));
    const c = await createComponent();
    c.form.setValue({ email: 'a@b.com', password: 'wrong' });

    c.submit();

    expect(c.errorMessage()).toBe('Invalid email or password.');
    expect(c.loading()).toBe(false);
  });

  it('uses the server message when rate limited (429)', async () => {
    authMock.login.mockReturnValue(throwError(() => ({ status: 429, error: { message: 'Slow down.' } })));
    const c = await createComponent();
    c.form.setValue({ email: 'a@b.com', password: 'secret' });

    c.submit();

    expect(c.errorMessage()).toBe('Slow down.');
  });

  it('shows a connectivity message when the server is unreachable (status 0)', async () => {
    authMock.login.mockReturnValue(throwError(() => ({ status: 0 })));
    const c = await createComponent();
    c.form.setValue({ email: 'a@b.com', password: 'secret' });

    c.submit();

    expect(c.errorMessage()).toContain('Unable to reach the server');
  });
});
