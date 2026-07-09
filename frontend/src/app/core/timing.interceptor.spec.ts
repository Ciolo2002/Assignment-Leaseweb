import { HttpClient, provideHttpClient, withInterceptors } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';

import { environment } from '../../environments/environment';
import { timingInterceptor } from './timing.interceptor';

const API_URL = `${environment.apiUrl}/api/servers`;

describe('timingInterceptor', () => {
  let http: HttpClient;
  let httpMock: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(withInterceptors([timingInterceptor])), provideHttpClientTesting()],
    });
    http = TestBed.inject(HttpClient);
    httpMock = TestBed.inject(HttpTestingController);
  });

  afterEach(() => {
    httpMock.verify();
    jest.restoreAllMocks();
  });

  it('logs a line for a successful API response', () => {
    const info = jest.spyOn(console, 'info').mockImplementation(() => undefined);

    http.get(API_URL).subscribe();
    httpMock.expectOne(API_URL).flush([]);

    expect(info).toHaveBeenCalledTimes(1);
    expect(info.mock.calls[0][0]).toContain('/api/servers');
  });

  it('stays silent for non-API requests', () => {
    const info = jest.spyOn(console, 'info').mockImplementation(() => undefined);

    http.get('https://cdn.example.com/logo.svg').subscribe();
    httpMock.expectOne('https://cdn.example.com/logo.svg').flush({});

    expect(info).not.toHaveBeenCalled();
  });

  it('logs a debug line when an API request fails', () => {
    const debug = jest.spyOn(console, 'debug').mockImplementation(() => undefined);

    http.get(API_URL).subscribe({ error: () => undefined });
    httpMock.expectOne(API_URL).flush(null, { status: 500, statusText: 'Server Error' });

    expect(debug).toHaveBeenCalledTimes(1);
  });
});
