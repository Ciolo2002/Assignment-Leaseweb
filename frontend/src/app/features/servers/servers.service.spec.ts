import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';

import { environment } from '../../../environments/environment';
import { EMPTY_SERVER_FILTER, ServersService } from './servers.service';

const BASE = `${environment.apiUrl}/api/servers`;
const emptyPage = { data: [], pagination: { page: 1, pageSize: 20, total: 0, totalPages: 0 } };

describe('ServersService', () => {
  let service: ServersService;
  let httpMock: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()],
    });
    service = TestBed.inject(ServersService);
    httpMock = TestBed.inject(HttpTestingController);
  });

  afterEach(() => httpMock.verify());

  it('sends only paging params when no filters are active', () => {
    service.list(2, 50, EMPTY_SERVER_FILTER).subscribe();

    const req = httpMock.expectOne((r) => r.url === BASE);
    expect(req.request.method).toBe('GET');
    expect(req.request.params.get('page')).toBe('2');
    expect(req.request.params.get('pageSize')).toBe('50');
    expect(req.request.params.has('ram')).toBe(false);
    expect(req.request.params.has('storageMin')).toBe(false);
    req.flush(emptyPage);
  });

  it('serialises active filters into the query string', () => {
    service
      .list(1, 20, { storageMin: 500, storageMax: 4000, ram: [64, 128], diskTypes: ['SSD', 'SAS'], datacenterId: 3 })
      .subscribe();

    const req = httpMock.expectOne((r) => r.url === BASE);
    expect(req.request.params.get('storageMin')).toBe('500');
    expect(req.request.params.get('storageMax')).toBe('4000');
    expect(req.request.params.get('ram')).toBe('64,128');
    expect(req.request.params.get('diskType')).toBe('SSD,SAS');
    expect(req.request.params.get('datacenter')).toBe('3');
    req.flush(emptyPage);
  });

  it('fetches the total count', () => {
    service.count().subscribe();

    const req = httpMock.expectOne(`${BASE}/count`);
    expect(req.request.method).toBe('GET');
    req.flush({ count: 7 });
  });

  it('deletes all servers', () => {
    service.deleteAll().subscribe();

    const req = httpMock.expectOne(BASE);
    expect(req.request.method).toBe('DELETE');
    req.flush({ deleted: 3 });
  });

  it('deletes a single server', () => {
    service.deleteOne(9).subscribe();

    const req = httpMock.expectOne(`${BASE}/9`);
    expect(req.request.method).toBe('DELETE');
    req.flush({ deleted: 1 });
  });

  it('uploads a multipart form for import', () => {
    service.import(new File(['data'], 'servers.xlsx')).subscribe();

    const req = httpMock.expectOne(`${BASE}/import`);
    expect(req.request.method).toBe('POST');
    expect(req.request.body instanceof FormData).toBe(true);
    req.flush({ imported: 1, skipped: 0, errors: [] });
  });

  it('fetches disk types and datacenters', () => {
    service.diskTypes().subscribe();
    httpMock.expectOne(`${environment.apiUrl}/api/disk-types`).flush(['SSD']);

    service.datacenters().subscribe();
    httpMock.expectOne(`${environment.apiUrl}/api/datacenters`).flush([{ id: 1, label: 'Amsterdam AMS-01' }]);
  });
});
