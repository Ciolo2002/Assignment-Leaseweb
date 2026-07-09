import { TestBed } from '@angular/core/testing';
import { ActivatedRouteSnapshot, CanActivateFn, Router, RouterStateSnapshot, UrlTree } from '@angular/router';

import { authGuard, loginGuard, rootRedirectGuard } from './auth.guard';
import { AuthService } from './auth.service';

describe('auth guards', () => {
  const urlTree = { toString: () => '/redirect' } as unknown as UrlTree;
  const authMock = { isLoggedIn: jest.fn() };
  const routerMock = { createUrlTree: jest.fn(() => urlTree) };

  function run(guard: CanActivateFn): boolean | UrlTree {
    return TestBed.runInInjectionContext(
      () => guard({} as ActivatedRouteSnapshot, {} as RouterStateSnapshot),
    ) as boolean | UrlTree;
  }

  beforeEach(() => {
    jest.clearAllMocks();
    TestBed.configureTestingModule({
      providers: [
        { provide: AuthService, useValue: authMock },
        { provide: Router, useValue: routerMock },
      ],
    });
  });

  it('rootRedirectGuard sends a logged-in visitor to /admin', () => {
    authMock.isLoggedIn.mockReturnValue(true);

    expect(run(rootRedirectGuard)).toBe(urlTree);
    expect(routerMock.createUrlTree).toHaveBeenCalledWith(['/admin']);
  });

  it('rootRedirectGuard sends an anonymous visitor to /login', () => {
    authMock.isLoggedIn.mockReturnValue(false);

    run(rootRedirectGuard);
    expect(routerMock.createUrlTree).toHaveBeenCalledWith(['/login']);
  });

  it('authGuard allows a logged-in user', () => {
    authMock.isLoggedIn.mockReturnValue(true);

    expect(run(authGuard)).toBe(true);
    expect(routerMock.createUrlTree).not.toHaveBeenCalled();
  });

  it('authGuard redirects an anonymous user to /login', () => {
    authMock.isLoggedIn.mockReturnValue(false);

    expect(run(authGuard)).toBe(urlTree);
    expect(routerMock.createUrlTree).toHaveBeenCalledWith(['/login']);
  });

  it('loginGuard redirects a logged-in user away to /admin', () => {
    authMock.isLoggedIn.mockReturnValue(true);

    expect(run(loginGuard)).toBe(urlTree);
    expect(routerMock.createUrlTree).toHaveBeenCalledWith(['/admin']);
  });

  it('loginGuard lets an anonymous user reach the login page', () => {
    authMock.isLoggedIn.mockReturnValue(false);

    expect(run(loginGuard)).toBe(true);
  });
});
