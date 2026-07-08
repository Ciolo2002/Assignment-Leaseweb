import { HttpErrorResponse, HttpInterceptorFn, HttpResponse } from '@angular/common/http';
import { inject } from '@angular/core';
import { Router } from '@angular/router';
import { catchError, tap, throwError } from 'rxjs';

import { environment } from '../../environments/environment';
import { AuthService } from './auth.service';

const LOGIN_ENDPOINT = `${environment.apiUrl}/api/auth/login`;

export const authInterceptor: HttpInterceptorFn = (req, next) => {
  const auth = inject(AuthService);
  const router = inject(Router);

  const token = auth.getToken();
  const isApiCall = req.url.startsWith(environment.apiUrl);
  const isLogin = req.url.startsWith(LOGIN_ENDPOINT);

  const request =
    token && isApiCall && !isLogin
      ? req.clone({ setHeaders: { Authorization: `Bearer ${token}` } })
      : req;

  return next(request).pipe(
    tap((event) => {
      if (event instanceof HttpResponse) {
        const refreshed = event.headers.get('X-New-Token');

        if (refreshed) {
          auth.setToken(refreshed);
        }
      }
    }),
    catchError((error: HttpErrorResponse) => {
      if (error.status === 401 && !isLogin) {
        auth.logout();
        router.navigate(['/login']);
      }

      return throwError(() => error);
    }),
  );
};
