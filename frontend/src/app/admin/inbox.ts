import { HttpClient, httpResource } from '@angular/common/http';
import { Component, inject, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { firstValueFrom } from 'rxjs';
import { I18n } from '../core/i18n';
import { OwnerRequest, PriceReport, errorText } from './models';

@Component({
  selector: 'app-inbox',
  imports: [RouterLink],
  templateUrl: './inbox.html',
})
export class Inbox {
  private readonly http = inject(HttpClient);
  protected readonly i18n = inject(I18n);

  protected readonly reports = httpResource<PriceReport[]>(() => '/api/admin/reports');
  protected readonly requests = httpResource<OwnerRequest[]>(() => '/api/admin/owner-requests');
  protected readonly busy = signal(false);
  protected readonly error = signal('');

  protected async resolve(report: PriceReport, accept: boolean): Promise<void> {
    await this.run(async () => {
      await firstValueFrom(this.http.post(`/api/admin/reports/${report.id}/resolve`, { accept }));
      this.reports.update((reports) => reports?.filter((other) => other.id !== report.id));
    });
  }

  protected async handled(request: OwnerRequest): Promise<void> {
    await this.run(async () => {
      await firstValueFrom(this.http.post(`/api/admin/owner-requests/${request.id}/handled`, null));
      this.requests.update((requests) => requests?.filter((other) => other.id !== request.id));
    });
  }

  private async run(action: () => Promise<void>): Promise<void> {
    this.busy.set(true);
    this.error.set('');
    try {
      await action();
    } catch (error) {
      this.error.set(errorText(error));
    } finally {
      this.busy.set(false);
    }
  }
}
