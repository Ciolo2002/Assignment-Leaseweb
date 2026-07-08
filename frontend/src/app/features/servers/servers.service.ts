import { HttpClient, HttpParams } from '@angular/common/http';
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

export interface ServerDiskCard {
  quantity: number;
  capacityGb: number;
  type: string;
}

export interface ServerCard {
  id: number;
  model: { manufacturer: string; name: string; code: string };
  ram: { capacityGb: number; type: string };
  storage: { totalGb: number; disks: ServerDiskCard[] };
  datacenter: { id: number; code: number; city: { code: string; name: string } };
  price: string;
  currency: { symbol: string; iso: string | null };
}

export interface Pagination {
  page: number;
  pageSize: number;
  total: number;
  totalPages: number;
}

export interface ServerPage {
  data: ServerCard[];
  pagination: Pagination;
}

@Injectable({ providedIn: 'root' })
export class ServersService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = `${environment.apiUrl}/api/servers`;

  list(page: number, pageSize: number): Observable<ServerPage> {
    const params = new HttpParams().set('page', page).set('pageSize', pageSize);

    return this.http.get<ServerPage>(this.baseUrl, { params });
  }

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
