import { HttpErrorResponse } from '@angular/common/http';
import { Component, inject, signal } from '@angular/core';

import { ServerFilters } from './server-filters';
import {
  DatacenterOption,
  DeleteResult,
  EMPTY_SERVER_FILTER,
  ImportResult,
  ServerCard,
  ServerFilterValue,
  ServersService,
} from './servers.service';

@Component({
  selector: 'app-servers',
  imports: [ServerFilters],
  templateUrl: './servers.html',
  styleUrl: './servers.css',
})
export class Servers {
  private readonly service = inject(ServersService);

  protected readonly count = signal<number | null>(null);
  protected readonly importing = signal(false);
  protected readonly deleting = signal(false);
  protected readonly errorMessage = signal<string | null>(null);
  protected readonly notice = signal<string | null>(null);
  protected readonly result = signal<ImportResult | null>(null);

  protected readonly servers = signal<ServerCard[]>([]);
  protected readonly listLoading = signal(false);
  protected readonly page = signal(1);
  protected readonly pageSize = signal(20);
  protected readonly total = signal(0);
  protected readonly totalPages = signal(0);
  protected readonly pageSizes = [10, 20, 50, 100];
  protected readonly deletingId = signal<number | null>(null);

  protected readonly diskTypes = signal<string[]>([]);
  protected readonly datacenters = signal<DatacenterOption[]>([]);
  protected readonly filters = signal<ServerFilterValue>(EMPTY_SERVER_FILTER);

  constructor() {
    this.loadOptions();
    this.reload();
  }

  protected onFiltersChange(value: ServerFilterValue): void {
    this.filters.set(value);
    this.page.set(1);
    this.loadServers();
  }

  protected onFileSelected(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    input.value = '';

    if (file) {
      this.importFile(file);
    }
  }

  protected deleteAll(): void {
    if (this.deleting()) {
      return;
    }
    if (!window.confirm('Delete ALL servers? This cannot be undone.')) {
      return;
    }

    this.deleting.set(true);
    this.resetMessages();
    this.service.deleteAll().subscribe({
      next: (response: DeleteResult) => {
        this.deleting.set(false);
        this.notice.set(`Deleted ${response.deleted} server${1 === response.deleted ? '' : 's'}.`);
        this.page.set(1);
        this.reload();
      },
      error: (error: HttpErrorResponse) => {
        this.deleting.set(false);
        this.errorMessage.set(this.describeError(error));
      },
    });
  }

  protected onPageSizeChange(event: Event): void {
    this.pageSize.set(Number((event.target as HTMLSelectElement).value));
    this.page.set(1);
    this.loadServers();
  }

  protected goToPage(page: number): void {
    if (page < 1 || (this.totalPages() > 0 && page > this.totalPages()) || page === this.page()) {
      return;
    }
    this.page.set(page);
    this.loadServers();
  }

  protected formatCapacity(gb: number): string {
    return gb >= 1000 && 0 === gb % 1000 ? `${gb / 1000} TB` : `${gb} GB`;
  }

  protected locationLabel(server: ServerCard): string {
    const code = String(server.datacenter.code).padStart(2, '0');

    return `${server.datacenter.city.name} · ${server.datacenter.city.code}-${code}`;
  }

  protected deleteServer(server: ServerCard): void {
    if (this.deletingId() !== null) {
      return;
    }
    if (!window.confirm(`Delete "${server.model.manufacturer} ${server.model.name}"?`)) {
      return;
    }

    this.deletingId.set(server.id);
    this.errorMessage.set(null);
    this.service.deleteOne(server.id).subscribe({
      next: () => {
        this.deletingId.set(null);
        this.reload();
      },
      error: (error: HttpErrorResponse) => {
        this.deletingId.set(null);
        this.errorMessage.set(this.describeError(error));
      },
    });
  }

  private reload(): void {
    this.loadCount();
    this.loadServers();
  }

  private loadOptions(): void {
    this.service.diskTypes().subscribe({
      next: (types) => this.diskTypes.set(types),
      error: () => this.diskTypes.set([]),
    });
    this.service.datacenters().subscribe({
      next: (datacenters) => this.datacenters.set(datacenters),
      error: () => this.datacenters.set([]),
    });
  }

  private loadServers(): void {
    this.listLoading.set(true);
    this.service.list(this.page(), this.pageSize(), this.filters()).subscribe({
      next: (result) => {
        this.servers.set(result.data);
        this.total.set(result.pagination.total);
        this.totalPages.set(result.pagination.totalPages);
        this.listLoading.set(false);
      },
      error: (error: HttpErrorResponse) => {
        this.listLoading.set(false);
        this.errorMessage.set(this.describeError(error));
      },
    });
  }

  private loadCount(): void {
    this.service.count().subscribe({
      next: (response) => this.count.set(response.count),
      error: () => this.count.set(null),
    });
  }

  private importFile(file: File): void {
    if (this.importing()) {
      return;
    }

    this.importing.set(true);
    this.resetMessages();
    this.service.import(file).subscribe({
      next: (result) => {
        this.importing.set(false);
        this.result.set(result);
        this.page.set(1);
        this.loadOptions();
        this.reload();
      },
      error: (error: HttpErrorResponse) => {
        this.importing.set(false);
        this.errorMessage.set(this.describeError(error));
      },
    });
  }

  private resetMessages(): void {
    this.errorMessage.set(null);
    this.notice.set(null);
    this.result.set(null);
  }

  private describeError(error: HttpErrorResponse): string {
    switch (error.status) {
      case 0:
        return 'Unable to reach the server. Please check your connection and try again.';
      case 401:
        return 'Your session has expired. Please sign in again.';
      case 422:
        return error.error?.message ?? 'The request could not be processed.';
      default:
        return 'Something went wrong. Please try again.';
    }
  }
}
