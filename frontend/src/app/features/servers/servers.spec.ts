import { TestBed } from '@angular/core/testing';
import { of, throwError } from 'rxjs';

import { EMPTY_SERVER_FILTER, ServerCard, ServersService } from './servers.service';
import { Servers } from './servers';

function card(id: number): ServerCard {
  return {
    id,
    model: { manufacturer: 'Dell', name: 'PowerEdge R740', code: 'R740' },
    ram: { capacityGb: 128, type: 'DDR4' },
    storage: { totalGb: 2000, disks: [] },
    datacenter: { id: 1, code: 1, city: { code: 'AMS', name: 'Amsterdam' } },
    price: '10.00',
    currency: { symbol: '€', iso: 'EUR' },
  };
}

function page(data: ServerCard[], total = data.length, totalPages = 1) {
  return { data, pagination: { page: 1, pageSize: 20, total, totalPages } };
}

describe('Servers', () => {
  const serviceMock = {
    list: jest.fn(),
    count: jest.fn(),
    deleteAll: jest.fn(),
    deleteOne: jest.fn(),
    import: jest.fn(),
    diskTypes: jest.fn(),
    datacenters: jest.fn(),
  };

  async function createComponent(): Promise<any> {
    await TestBed.configureTestingModule({
      imports: [Servers],
      providers: [{ provide: ServersService, useValue: serviceMock }],
    }).compileComponents();

    return TestBed.createComponent(Servers).componentInstance;
  }

  beforeEach(() => {
    jest.clearAllMocks();
    serviceMock.diskTypes.mockReturnValue(of(['SSD', 'SAS']));
    serviceMock.datacenters.mockReturnValue(of([{ id: 1, label: 'Amsterdam AMS-01' }]));
    serviceMock.count.mockReturnValue(of({ count: 12 }));
    serviceMock.list.mockReturnValue(of(page([card(1)], 1, 1)));
    serviceMock.deleteAll.mockReturnValue(of({ deleted: 3 }));
    serviceMock.deleteOne.mockReturnValue(of({ deleted: 1 }));
    serviceMock.import.mockReturnValue(of({ imported: 2, skipped: 0, errors: [] }));
  });

  afterEach(() => jest.restoreAllMocks());

  it('loads options, count and the first page on creation', async () => {
    const c = await createComponent();

    expect(c.diskTypes()).toEqual(['SSD', 'SAS']);
    expect(c.datacenters()).toEqual([{ id: 1, label: 'Amsterdam AMS-01' }]);
    expect(c.count()).toBe(12);
    expect(c.servers()).toHaveLength(1);
    expect(c.total()).toBe(1);
    expect(c.totalPages()).toBe(1);
    expect(c.listLoading()).toBe(false);
  });

  it('applies filters and reloads from page 1', async () => {
    const c = await createComponent();
    serviceMock.list.mockClear();
    const filters = { ...EMPTY_SERVER_FILTER, ram: [64] };

    c.onFiltersChange(filters);

    expect(c.filters()).toEqual(filters);
    expect(c.page()).toBe(1);
    expect(serviceMock.list).toHaveBeenCalledWith(1, 20, filters);
  });

  it('changes the page size and reloads', async () => {
    const c = await createComponent();
    serviceMock.list.mockClear();

    c.onPageSizeChange({ target: { value: '50' } } as unknown as Event);

    expect(c.pageSize()).toBe(50);
    expect(serviceMock.list).toHaveBeenCalledWith(1, 50, c.filters());
  });

  it('ignores out-of-range page navigation', async () => {
    const c = await createComponent();
    serviceMock.list.mockClear();

    c.goToPage(0);
    c.goToPage(1);

    expect(serviceMock.list).not.toHaveBeenCalled();
  });

  it('navigates to a valid page and reloads', async () => {
    serviceMock.list.mockReturnValue(of(page([card(1)], 60, 3)));
    const c = await createComponent();
    serviceMock.list.mockClear();

    c.goToPage(2);

    expect(c.page()).toBe(2);
    expect(serviceMock.list).toHaveBeenCalledWith(2, 20, c.filters());
  });

  it('deletes all servers after confirmation', async () => {
    jest.spyOn(window, 'confirm').mockReturnValue(true);
    const c = await createComponent();

    c.deleteAll();

    expect(serviceMock.deleteAll).toHaveBeenCalledTimes(1);
    expect(c.notice()).toContain('Deleted 3 servers');
  });

  it('does not delete all when the confirmation is dismissed', async () => {
    jest.spyOn(window, 'confirm').mockReturnValue(false);
    const c = await createComponent();

    c.deleteAll();

    expect(serviceMock.deleteAll).not.toHaveBeenCalled();
  });

  it('deletes a single server after confirmation', async () => {
    jest.spyOn(window, 'confirm').mockReturnValue(true);
    const c = await createComponent();

    c.deleteServer(card(1));

    expect(serviceMock.deleteOne).toHaveBeenCalledWith(1);
  });

  it('reports a friendly error when the list fails to load', async () => {
    serviceMock.list.mockReturnValue(throwError(() => ({ status: 500 })));

    const c = await createComponent();

    expect(c.errorMessage()).toBe('Something went wrong. Please try again.');
    expect(c.listLoading()).toBe(false);
  });

  it('formats capacity and location labels', async () => {
    const c = await createComponent();

    expect(c.formatCapacity(2000)).toBe('2 TB');
    expect(c.formatCapacity(512)).toBe('512 GB');
    expect(c.locationLabel(card(1))).toBe('Amsterdam · AMS-01');
  });
});
