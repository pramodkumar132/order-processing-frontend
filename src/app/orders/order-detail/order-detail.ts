import { Component, inject, signal } from '@angular/core';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { OrdersApi } from '../../services/orders-api';
import { OrderDetail as OrderDetailModel } from '../../models/order';

@Component({
  selector: 'app-order-detail',
  imports: [RouterLink],
  templateUrl: './order-detail.html',
  styleUrl: './order-detail.scss'
})
export class OrderDetail {
  private api = inject(OrdersApi);
  private route = inject(ActivatedRoute);

  order = signal<OrderDetailModel | null>(null);
  loading = signal(true);
  actionMessage = signal<string | null>(null);
  orderId = '';

  constructor() {
    this.orderId = this.route.snapshot.paramMap.get('id') ?? '';
    this.load();
  }

  load(): void {
    this.loading.set(true);
    this.api.get(this.orderId).subscribe({
      next: (o) => {
        this.order.set(o);
        this.loading.set(false);
      },
      error: () => this.loading.set(false)
    });
  }

  retry(): void {
    this.actionMessage.set('Retrying undo…');
    this.api.retry(this.orderId).subscribe({
      next: () => {
        this.actionMessage.set('Retry triggered.');
        this.load();
      },
      error: () => this.actionMessage.set('Retry failed to trigger.')
    });
  }

  markShipped(): void {
    this.actionMessage.set('Marking shipped…');
    this.api.markShipped(this.orderId).subscribe({
      next: () => {
        this.actionMessage.set('Marked as shipped.');
        this.load();
      },
      error: () => this.actionMessage.set('Could not mark as shipped.')
    });
  }
}
