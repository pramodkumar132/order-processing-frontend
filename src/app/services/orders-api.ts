import { Injectable, inject } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../environments/environment';
import { OrderDetail, OrderListItem, PaginatedResponse } from '../models/order';

@Injectable({ providedIn: 'root' })
export class OrdersApi {
  private http = inject(HttpClient);
  private base = environment.apiBase;

  list(page: number, perPage: number, status?: string): Observable<PaginatedResponse<OrderListItem>> {
    let params = new HttpParams().set('page', page).set('per_page', perPage);
    if (status) {
      params = params.set('status', status);
    }
    return this.http.get<PaginatedResponse<OrderListItem>>(`${this.base}/orders`, { params });
  }

  get(orderId: string): Observable<OrderDetail> {
    return this.http.get<OrderDetail>(`${this.base}/orders/${orderId}`);
  }

  retry(orderId: string): Observable<{ ok: boolean }> {
    return this.http.post<{ ok: boolean }>(`${this.base}/orders/${orderId}/retry`, {});
  }

  markShipped(orderId: string): Observable<{ ok: boolean }> {
    return this.http.post<{ ok: boolean }>(`${this.base}/orders/${orderId}/ship`, {});
  }
}
