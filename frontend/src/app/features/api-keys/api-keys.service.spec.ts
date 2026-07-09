import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';

import { environment } from '../../../environments/environment';
import { ApiKeysService } from './api-keys.service';

const BASE = `${environment.apiUrl}/api/api-keys`;

describe('ApiKeysService', () => {
  let service: ApiKeysService;
  let httpMock: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()],
    });
    service = TestBed.inject(ApiKeysService);
    httpMock = TestBed.inject(HttpTestingController);
  });

  afterEach(() => httpMock.verify());

  it('lists keys', () => {
    let result: unknown;
    service.list().subscribe((r) => (result = r));

    const req = httpMock.expectOne(BASE);
    expect(req.request.method).toBe('GET');
    req.flush([{ id: 1, name: 'CI', prefix: 'lsw_1', createdAt: '2026-07-09T10:00:00+00:00' }]);

    expect(result).toHaveLength(1);
  });

  it('creates a key with the given name', () => {
    service.create('Billing').subscribe();

    const req = httpMock.expectOne(BASE);
    expect(req.request.method).toBe('POST');
    expect(req.request.body).toEqual({ name: 'Billing' });
    req.flush({ id: 2, name: 'Billing', prefix: 'lsw_2', createdAt: 'x', token: 'lsw_secret' });
  });

  it('deletes a key by id', () => {
    service.delete(7).subscribe();

    const req = httpMock.expectOne(`${BASE}/7`);
    expect(req.request.method).toBe('DELETE');
    req.flush(null);
  });
});
