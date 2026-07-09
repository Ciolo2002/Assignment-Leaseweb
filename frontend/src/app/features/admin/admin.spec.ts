import { TestBed } from '@angular/core/testing';
import { Router } from '@angular/router';

import { AuthService } from '../../core/auth.service';
import { Admin } from './admin';

describe('Admin', () => {
  const authMock = { getUserEmail: jest.fn(), logout: jest.fn() };
  const routerMock = { navigate: jest.fn() };

  // Built without rendering the template: the layout uses routerLink, which would
  // otherwise require a full router setup that adds nothing to these unit checks.
  function createComponent(): any {
    TestBed.configureTestingModule({
      providers: [
        { provide: AuthService, useValue: authMock },
        { provide: Router, useValue: routerMock },
      ],
    });

    return TestBed.runInInjectionContext(() => new Admin());
  }

  beforeEach(() => jest.clearAllMocks());

  it('exposes the signed-in email', () => {
    authMock.getUserEmail.mockReturnValue('admin@leaseweb.test');

    const c = createComponent();

    expect(c.email).toBe('admin@leaseweb.test');
  });

  it('logs out and returns to the login page', () => {
    authMock.getUserEmail.mockReturnValue('admin@leaseweb.test');
    const c = createComponent();

    c.logout();

    expect(authMock.logout).toHaveBeenCalledTimes(1);
    expect(routerMock.navigate).toHaveBeenCalledWith(['/login']);
  });
});
