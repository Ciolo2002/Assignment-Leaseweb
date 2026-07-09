import { TestBed } from '@angular/core/testing';
import { of, throwError } from 'rxjs';

import { ApiKeys } from './api-keys';
import { ApiKeysService } from './api-keys.service';

describe('ApiKeys', () => {
  const serviceMock = { list: jest.fn(), create: jest.fn(), delete: jest.fn() };

  async function createComponent(): Promise<any> {
    await TestBed.configureTestingModule({
      imports: [ApiKeys],
      providers: [{ provide: ApiKeysService, useValue: serviceMock }],
    }).compileComponents();

    return TestBed.createComponent(ApiKeys).componentInstance;
  }

  beforeEach(() => {
    jest.clearAllMocks();
    serviceMock.list.mockReturnValue(of([]));
    serviceMock.create.mockReturnValue(of({}));
    serviceMock.delete.mockReturnValue(of(undefined));
  });

  afterEach(() => jest.restoreAllMocks());

  it('loads the existing keys on creation', async () => {
    serviceMock.list.mockReturnValue(of([{ id: 1, name: 'CI', prefix: 'lsw_1', createdAt: 'x' }]));

    const c = await createComponent();

    expect(serviceMock.list).toHaveBeenCalledTimes(1);
    expect(c.keys()).toHaveLength(1);
    expect(c.loading()).toBe(false);
  });

  it('does not create a key with an empty name', async () => {
    const c = await createComponent();
    c.form.setValue({ name: '' });

    c.create();

    expect(serviceMock.create).not.toHaveBeenCalled();
  });

  it('creates a key and exposes the plaintext token once', async () => {
    const created = { id: 2, name: 'Billing', prefix: 'lsw_2', createdAt: 'x', token: 'lsw_secret' };
    serviceMock.create.mockReturnValue(of(created));
    const c = await createComponent();
    c.form.setValue({ name: 'Billing' });

    c.create();

    expect(serviceMock.create).toHaveBeenCalledWith('Billing');
    expect(c.createdKey()).toEqual(created);
    expect(c.keys()[0].id).toBe(2);
    expect(c.creating()).toBe(false);
  });

  it('surfaces the server message on a validation error (422)', async () => {
    serviceMock.create.mockReturnValue(throwError(() => ({ status: 422, error: { message: 'Name is taken' } })));
    const c = await createComponent();
    c.form.setValue({ name: 'dup' });

    c.create();

    expect(c.errorMessage()).toBe('Name is taken');
  });

  it('removes a key after the confirmation is accepted', async () => {
    jest.spyOn(window, 'confirm').mockReturnValue(true);
    serviceMock.list.mockReturnValue(of([{ id: 5, name: 'Old', prefix: 'lsw_5', createdAt: 'x' }]));
    const c = await createComponent();

    c.remove({ id: 5, name: 'Old', prefix: 'lsw_5', createdAt: 'x' });

    expect(serviceMock.delete).toHaveBeenCalledWith(5);
    expect(c.keys().find((k: { id: number }) => k.id === 5)).toBeUndefined();
  });

  it('keeps the key when the confirmation is dismissed', async () => {
    jest.spyOn(window, 'confirm').mockReturnValue(false);
    const c = await createComponent();

    c.remove({ id: 5, name: 'Old', prefix: 'lsw_5', createdAt: 'x' });

    expect(serviceMock.delete).not.toHaveBeenCalled();
  });
});
