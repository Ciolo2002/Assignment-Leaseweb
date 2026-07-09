import { HttpInterceptorFn, HttpResponse } from '@angular/common/http';
import { tap } from 'rxjs';

import { environment } from '../../environments/environment';

/**
 * Logs how long each API call takes, measured from the moment the request
 * leaves the app to when its response arrives, so slow endpoints are visible
 * in the browser console.
 */
export const timingInterceptor: HttpInterceptorFn = (req, next) => {
  if (!req.url.startsWith(environment.apiUrl)) {
    return next(req);
  }

  const startedAt = performance.now();

  return next(req).pipe(
    tap({
      next: (event) => {
        if (event instanceof HttpResponse) {
          const elapsed = Math.round(performance.now() - startedAt);
          console.info(`[api] ${req.method} ${req.urlWithParams} → ${event.status} in ${elapsed}ms`);
        }
      },
      error: () => {
        const elapsed = Math.round(performance.now() - startedAt);
        console.debug(`[api] ${req.method} ${req.urlWithParams} failed in ${elapsed}ms`);
      },
    }),
  );
};
