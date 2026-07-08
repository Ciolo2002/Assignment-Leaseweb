import { Component, input, output, signal } from '@angular/core';

import { DatacenterOption, ServerFilterValue } from './servers.service';

@Component({
  selector: 'app-server-filters',
  templateUrl: './server-filters.html',
  styleUrl: './server-filters.css',
})
export class ServerFilters {
  readonly diskTypeOptions = input<string[]>([]);
  readonly datacenterOptions = input<DatacenterOption[]>([]);
  readonly filtersChange = output<ServerFilterValue>();

  protected readonly storageSteps = [0, 250, 500, 1000, 2000, 3000, 4000, 8000, 12000, 24000, 48000, 72000];
  protected readonly ramOptions = [2, 4, 8, 12, 16, 24, 32, 48, 64, 96];

  protected readonly minIndex = signal(0);
  protected readonly maxIndex = signal(this.storageSteps.length - 1);
  protected readonly selectedRam = signal<number[]>([]);
  protected readonly selectedDiskTypes = signal<string[]>([]);
  protected readonly datacenterId = signal<number | null>(null);
  protected readonly diskTypesOpen = signal(false);

  protected onMinInput(event: Event): void {
    const input = event.target as HTMLInputElement;
    const clamped = Math.min(Number(input.value), this.maxIndex());
    input.value = String(clamped);
    this.minIndex.set(clamped);
  }

  protected onMaxInput(event: Event): void {
    const input = event.target as HTMLInputElement;
    const clamped = Math.max(Number(input.value), this.minIndex());
    input.value = String(clamped);
    this.maxIndex.set(clamped);
  }

  protected commit(): void {
    this.emit();
  }

  protected toggleRam(value: number): void {
    this.selectedRam.update((current) =>
      current.includes(value) ? current.filter((item) => item !== value) : [...current, value],
    );
    this.emit();
  }

  protected toggleDiskTypesOpen(): void {
    this.diskTypesOpen.update((open) => !open);
  }

  protected closeDiskTypes(): void {
    this.diskTypesOpen.set(false);
  }

  protected toggleDiskType(type: string): void {
    this.selectedDiskTypes.update((current) =>
      current.includes(type) ? current.filter((item) => item !== type) : [...current, type],
    );
    this.emit();
  }

  protected removeDiskType(type: string, event: Event): void {
    event.stopPropagation();
    this.selectedDiskTypes.update((current) => current.filter((item) => item !== type));
    this.emit();
  }

  protected onDatacenterChange(event: Event): void {
    const value = (event.target as HTMLSelectElement).value;
    this.datacenterId.set(value ? Number(value) : null);
    this.emit();
  }

  protected reset(): void {
    this.minIndex.set(0);
    this.maxIndex.set(this.storageSteps.length - 1);
    this.selectedRam.set([]);
    this.selectedDiskTypes.set([]);
    this.datacenterId.set(null);
    this.emit();
  }

  protected formatStorage(gb: number): string {
    return gb >= 1000 ? `${gb / 1000} TB` : `${gb} GB`;
  }

  protected fillLeft(): number {
    return (this.minIndex() / (this.storageSteps.length - 1)) * 100;
  }

  protected fillRight(): number {
    return 100 - (this.maxIndex() / (this.storageSteps.length - 1)) * 100;
  }

  private emit(): void {
    const lastIndex = this.storageSteps.length - 1;

    this.filtersChange.emit({
      storageMin: this.minIndex() > 0 ? this.storageSteps[this.minIndex()] : null,
      storageMax: this.maxIndex() < lastIndex ? this.storageSteps[this.maxIndex()] : null,
      ram: this.selectedRam(),
      diskTypes: this.selectedDiskTypes(),
      datacenterId: this.datacenterId(),
    });
  }
}
