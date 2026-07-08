import { HttpErrorResponse } from '@angular/common/http';
import { Component, inject, signal } from '@angular/core';

import { DeleteResult, ImportResult, ServersService } from './servers.service';

@Component({
  selector: 'app-servers',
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

  constructor() {
    this.loadCount();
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
        this.loadCount();
      },
      error: (error: HttpErrorResponse) => {
        this.deleting.set(false);
        this.errorMessage.set(this.describeError(error));
      },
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
        this.loadCount();
      },
      error: (error: HttpErrorResponse) => {
        this.importing.set(false);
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
        return error.error?.message ?? 'The file could not be processed.';
      default:
        return 'Something went wrong. Please try again.';
    }
  }
}
