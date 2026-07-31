import { Routes } from '@angular/router';
import { OrderList } from './orders/order-list/order-list';
import { OrderDetail } from './orders/order-detail/order-detail';

export const routes: Routes = [
  { path: '', redirectTo: 'orders', pathMatch: 'full' },
  { path: 'orders', component: OrderList },
  { path: 'orders/:id', component: OrderDetail },
];
