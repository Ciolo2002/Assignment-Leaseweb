import { HttpClient } from '@angular/common/http';
import { Injectable, inject, signal } from '@angular/core';
import { Observable, tap } from 'rxjs';

import { environment } from '../../environments/environment';

export interface LoginResponse {
  token: string;
  expiresIn: number;
  user: { email: string; roles: string[] };
}

interface TokenPayload {
  sub?: string;
  roles?: string[];
  exp?: number;
}

const TOKEN_KEY = 'leaseweb.admin.token';

@Injectable({ providedIn: 'root' })
export class AuthService {
  private readonly http = inject(HttpClient);
  readonly token = signal<string | null>(this.readStoredToken());

  login(email: string, password: string): Observable<LoginResponse> {
    return this.http
      .post<LoginResponse>(`${environment.apiUrl}/api/auth/login`, { email, password })
      .pipe(tap((response) => this.setToken(response.token)));
  }

  logout(): void {
    this.token.set(null);
    localStorage.removeItem(TOKEN_KEY);
  }

  setToken(token: string): void {
    this.token.set(token);
    localStorage.setItem(TOKEN_KEY, token);
  }

  getToken(): string | null {
    return this.token();
  }

  isLoggedIn(): boolean {
    return this.isValid(this.token());
  }

  getUserEmail(): string | null {
    return this.decode(this.token())?.sub ?? null;
  }

  private readStoredToken(): string | null {
    const stored = localStorage.getItem(TOKEN_KEY);
    return this.isValid(stored) ? stored : null;
  }

  private isValid(token: string | null): boolean {
    const payload = this.decode(token);

    return !!payload && typeof payload.exp === 'number' && payload.exp * 1000 > Date.now();
  }

  private decode(token: string | null): TokenPayload | null {
    if (!token) {
      return null;
    }

    const parts = token.split('.');

    if (parts.length !== 3) {
      return null;
    }

    try {
      const json = atob(parts[1].replace(/-/g, '+').replace(/_/g, '/'));

      return JSON.parse(json) as TokenPayload;
    } catch {
      return null;
    }

  }
}