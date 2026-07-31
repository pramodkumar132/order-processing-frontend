export type OrderStatus =
  | 'pending'
  | 'in_progress'
  | 'placed'
  | 'cancelling'
  | 'cancelled'
  | 'needs_attention'
  | 'shipped';

export interface OrderStep {
  step: 'create_order' | 'reserve_inventory' | 'charge_payment' | 'create_shipment';
  action: 'do' | 'undo';
  status: 'pending' | 'running' | 'success' | 'failed';
  attempt: number;
  max_attempts: number;
  last_error: string | null;
  started_at: string | null;
  finished_at: string | null;
}

export interface OrderListItem {
  order_id: string;
  sku: string;
  qty: number;
  amount: string;
  status: OrderStatus;
  steps_summary: string;
  created_at: string;
}

export interface OrderDetail {
  order_id: string;
  sku: string;
  qty: number;
  amount: string;
  status: OrderStatus;
  fail_at: string | null;
  comp_fail_at: string | null;
  created_at: string;
  updated_at: string;
  steps: OrderStep[];
}

export interface PaginatedResponse<T> {
  data: T[];
  meta: {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
  };
}
