import { TestBed } from '@angular/core/testing';

import { ServerFilters } from './server-filters';
import { ServerFilterValue } from './servers.service';

describe('ServerFilters', () => {
  async function setup(): Promise<{ instance: any; emitted: ServerFilterValue[] }> {
    await TestBed.configureTestingModule({ imports: [ServerFilters] }).compileComponents();

    const instance = TestBed.createComponent(ServerFilters).componentInstance as any;
    const emitted: ServerFilterValue[] = [];
    instance.filtersChange.subscribe((value: ServerFilterValue) => emitted.push(value));

    return { instance, emitted };
  }

  function last(emitted: ServerFilterValue[]): ServerFilterValue {
    return emitted[emitted.length - 1];
  }

  it('emits null storage bounds when the full range is selected', async () => {
    const { instance, emitted } = await setup();

    instance.commit();

    expect(last(emitted)).toEqual({
      storageMin: null,
      storageMax: null,
      ram: [],
      diskTypes: [],
      datacenterId: null,
    });
  });

  it('toggles ram values on and off', async () => {
    const { instance, emitted } = await setup();

    instance.toggleRam(64);
    instance.toggleRam(128);
    instance.toggleRam(64);

    expect(last(emitted).ram).toEqual([128]);
  });

  it('adds and removes disk types', async () => {
    const { instance, emitted } = await setup();

    instance.toggleDiskType('SSD');
    instance.toggleDiskType('SAS');
    instance.removeDiskType('SSD', { stopPropagation: () => undefined } as unknown as Event);

    expect(last(emitted).diskTypes).toEqual(['SAS']);
  });

  it('maps slider indices to storage values', async () => {
    const { instance, emitted } = await setup();

    instance.minIndex.set(2);
    instance.maxIndex.set(6);
    instance.commit();

    expect(last(emitted).storageMin).toBe(500);
    expect(last(emitted).storageMax).toBe(4000);
  });

  it('resets back to the empty filter', async () => {
    const { instance, emitted } = await setup();
    instance.toggleRam(64);

    instance.reset();

    expect(last(emitted)).toEqual({
      storageMin: null,
      storageMax: null,
      ram: [],
      diskTypes: [],
      datacenterId: null,
    });
  });

  it('formats storage sizes', async () => {
    const { instance } = await setup();

    expect(instance.formatStorage(500)).toBe('500 GB');
    expect(instance.formatStorage(2000)).toBe('2 TB');
  });
});
