import { Component, inject, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { OrdersApi } from '../../services/orders-api';
import { OrderListItem, OrderStatus } from '../../models/order';

@Component({
  selector: 'app-order-list',
  imports: [RouterLink],
  templateUrl: './order-list.html',
  styleUrl: './order-list.scss'
})
export class OrderList {
  private api = inject(OrdersApi);

  orders = signal<OrderListItem[]>([]);
  page = signal(1);
  lastPage = signal(1);
  total = signal(0);
  perPage = 20;
  status = signal<string>('');
  loading = signal(false);

  statuses: OrderStatus[] = ['pending', 'in_progress', 'placed', 'cancelling', 'cancelled', 'needs_attention', 'shipped'];

  constructor() {
    this.load();
  }

  load(): void {
    this.loading.set(true);
    this.api.list(this.page(), this.perPage, this.status() || undefined).subscribe({
      next: (res) => {
        this.orders.set(res.data);
        this.lastPage.set(res.meta.last_page);
        this.total.set(res.meta.total);
        this.loading.set(false);
      },
      error: () => this.loading.set(false)
    });
  }

  onStatusChange(value: string): void {
    this.status.set(value);
    this.page.set(1);
    this.load();
  }

  prevPage(): void {
    if (this.page() > 1) {
      this.page.set(this.page() - 1);
      this.load();
    }
  }

  nextPage(): void {
    if (this.page() < this.lastPage()) {
      this.page.set(this.page() + 1);
      this.load();
    }
  }
}
