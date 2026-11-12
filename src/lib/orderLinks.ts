import type { Order, ServiceRequest } from '../types';

/** Readable key for an order: course slug, service slug, or legacy numeric id. */
export function orderKey(order: Pick<Order, 'id' | 'course_slug' | 'service_slug'>): string {
  return order.course_slug || order.service_slug || String(order.id);
}

export function orderPaymentPath(order: Pick<Order, 'id' | 'course_slug' | 'service_slug'>): string {
  return `/pay/${orderKey(order)}`;
}

export function orderInvoicePath(order: Pick<Order, 'id' | 'course_slug' | 'service_slug'>): string {
  return `/invoice/${orderKey(order)}`;
}

/** Service requests share the catalogue service slug; fall back for old records. */
export function serviceRequestKey(request: Pick<ServiceRequest, 'id' | 'service_slug'>): string {
  return request.service_slug || String(request.id);
}

export function servicePaymentPath(request: Pick<ServiceRequest, 'id' | 'service_slug'>): string {
  return `/service-pay/${serviceRequestKey(request)}`;
}
