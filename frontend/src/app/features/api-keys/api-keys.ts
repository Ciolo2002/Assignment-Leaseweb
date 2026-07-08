import { DatePipe } from '@angular/common';
import { HttpErrorResponse } from '@angular/common/http';
import { Component, computed, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';

import { ApiKey, ApiKeysService, CreatedApiKey } from './api-keys.service';

@Component({
  selector: 'app-api-keys',
  imports: [ReactiveFormsModule, DatePipe],
  templateUrl: './api-keys.html',
  styleUrl: './api-keys.css',
})
export class ApiKeys {
  private readonly fb = inject(FormBuilder);
  private readonly service = inject(ApiKeysService);

  protected readonly keys = signal<ApiKey[]>([]);
  protected readonly loading = signal(false);
  protected readonly creating = signal(false);
  protected readonly deletingId = signal<number | null>(null);
  protected readonly errorMessage = signal<string | null>(null);

  protected readonly createdKey = signal<CreatedApiKey | null>(null);
  protected readonly revealed = signal(false);
  protected readonly copied = signal(false);

  protected readonly maskedToken = computed(() => {
    const created = this.createdKey();
    return created ? `${created.prefix}${'•'.repeat(24)}` : '';
  });

  protected readonly form = this.fb.nonNullable.group({
    name: ['', [Validators.required, Validators.maxLength(100)]],
  });

  constructor() {
    this.load();
  }

  protected load(): void {
    this.loading.set(true);
    this.errorMessage.set(null);
    this.service.list().subscribe({
      next: (keys) => {
        this.keys.set(keys);
        this.loading.set(false);
      },
      error: (error: HttpErrorResponse) => {
        this.loading.set(false);
        this.errorMessage.set(this.describeError(error));
      },
    });
  }

  protected create(): void {
    if (this.creating()) {
      return;
    }
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }
    this.creating.set(true);
    this.errorMessage.set(null);
    const { name } = this.form.getRawValue();
    this.service.create(name).subscribe({
      next: (created) => {
        this.creating.set(false);
        this.createdKey.set(created);
        this.revealed.set(false);
        this.copied.set(false);
        this.keys.update((current) => [this.toListItem(created), ...current]);
        this.form.reset({ name: '' });
      },
      error: (error: HttpErrorResponse) => {
        this.creating.set(false);
        this.errorMessage.set(this.describeError(error));
      },
    });
  }

  protected remove(key: ApiKey): void {
    if (this.deletingId() !== null) {
      return;
    }
    const confirmed = window.confirm(
      `Delete the API key "${key.name}"? Applications using it will immediately stop working.`,
    );
    if (!confirmed) {
      return;
    }
    this.deletingId.set(key.id);
    this.errorMessage.set(null);
    this.service.delete(key.id).subscribe({
      next: () => {
        this.deletingId.set(null);
        this.keys.update((current) => current.filter((item) => item.id !== key.id));
        if (this.createdKey()?.id === key.id) {
          this.createdKey.set(null);
        }
      },
      error: (error: HttpErrorResponse) => {
        this.deletingId.set(null);
        this.errorMessage.set(this.describeError(error));
      },
    });
  }

  protected toggleReveal(): void {
    this.revealed.update((value) => !value);
  }

  protected copyToken(): void {
    const created = this.createdKey();
    if (!created) {
      return;
    }
    void navigator.clipboard?.writeText(created.token).then(() => this.copied.set(true));
  }

  protected dismissCreated(): void {
    this.createdKey.set(null);
  }

  private toListItem(created: CreatedApiKey): ApiKey {
    return {
      id: created.id,
      name: created.name,
      prefix: created.prefix,
      createdAt: created.createdAt,
    };
  }

  private describeError(error: HttpErrorResponse): string {
    switch (error.status) {
      case 0:
        return 'Unable to reach the server. Please check your connection and try again.';
      case 401:
        return 'Your session has expired. Please sign in again.';
      case 422:
        return error.error?.message ?? 'Please provide a valid name.';
      default:
        return 'Something went wrong. Please try again.';
    }
  }
}