import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';

import { environment } from '../../../environments/environment';

export interface ServerCount {
  count: number;
}

export interface DeleteResult {
  deleted: number;
}

export interface ImportResult {
  imported: number;
  skipped: number;
  errors: string[];
}

@Injectable({ providedIn: 'root' })
export class ServersService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = `${environment.apiUrl}/api/servers`;

  count(): Observable<ServerCount> {
    return this.http.get<ServerCount>(`${this.baseUrl}/count`);
  }

  deleteAll(): Observable<DeleteResult> {
    return this.http.delete<DeleteResult>(this.baseUrl);
  }

  import(file: File): Observable<ImportResult> {
    const form = new FormData();
    form.append('file', file);

    return this.http.post<ImportResult>(`${this.baseUrl}/import`, form);
  }
}
