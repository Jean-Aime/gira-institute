<?php

declare(strict_types=1);

namespace Gira\Controllers;

use Gira\Core\Audit;
use Gira\Core\Auth;
use Gira\Core\Database;
use Gira\Core\Notify;
use Gira\Core\Reference;
use Gira\Core\Request;
use Gira\Core\Response;
use Gira\Core\Settings;
use Gira\Core\Validator;

/** Product orders and printable invoices. */
final class OrderController
{
    public function createProductOrder(): void
    {
        $user = Auth::requireUser();
        $data = Request::body();
        $items = $data['items'] ?? null;
        $errors = Validator::check($data, [
            'shipping_address' => 'required|min:10|max:1000',
            'payment_method' => 'required|in:mobile_money,bank_transfer',
        ]);
        if (!is_array($items) || $items === []) {
            $errors['items'] = 'Your cart is empty.';
        }
        Validator::abortIfInvalid($errors);

        $result = Database::transaction(function () use ($user, $items, $data): array {
            $lineItems = [];
            $total = 0.0;

            foreach ($items as $item) {
                $productId = (int) ($item['product_id'] ?? 0);
                $quantity = max(1, (int) ($item['quantity'] ?? 1));
                if ($productId <= 0) {
                    throw new \Gira\Core\ValidationException('A cart item is invalid.');
                }
                $product = Database::one('SELECT * FROM products WHERE id = ? AND is_active = 1 FOR UPDATE', [$productId]);
                if (!$product) {
                    throw new \Gira\Core\ValidationException('A product in your cart is no longer available.');
                }
                if ((int) $product['stock_quantity'] < $quantity) {
                    throw new \Gira\Core\ValidationException(
                        'Only ' . (int) $product['stock_quantity'] . ' unit(s) of "' . $product['name'] . '" remain in stock.'
                    );
                }
                $unitPrice = (float) $product['price'];
                $lineTotal = round($unitPrice * $quantity, 2);
                $total += $lineTotal;
                $lineItems[] = [
                    'product_id' => $productId,
                    'name' => $product['name'],
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'total_price' => $lineTotal,
                ];
                Database::execute(
                    'UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?',
                    [$quantity, $productId]
                );
            }

            $orderNumber = Reference::order();
            $orderId = Database::insert('product_orders', [
                'user_id' => $user['id'],
                'order_number' => $orderNumber,
                'total_amount' => $total,
                'status' => 'pending',
                'payment_method' => (string) $data['payment_method'],
                'payment_status' => 'pending',
                'shipping_address' => trim((string) $data['shipping_address']),
                'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            foreach ($lineItems as $line) {
                // order_items has no foreign key; for product purchases its
                // order_id refers to product_orders.id (the product order book).
                Database::insert('order_items', [
                    'order_id' => $orderId,
                    'product_id' => $line['product_id'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'total_price' => $line['total_price'],
                ]);
            }

            return ['id' => $orderId, 'reference' => $orderNumber, 'total' => $total, 'items' => $lineItems];
        });

        $message = $user['full_name'] . ' placed product order ' . $result['reference'] . '.';
        Notify::staff('New product order', $message, 'product_order', '/admin/product-orders');
        Notify::staffEmail('New product order', $message, '/admin/product-orders');
        Notify::user($user['id'], 'Order received', 'Order ' . $result['reference'] . ' has been received and is awaiting payment confirmation.', 'order', '/orders');

        Response::json([
            'order' => $result,
            'currency' => Settings::get('currency', 'RWF'),
            'payment' => [
                'method' => (string) $data['payment_method'],
                'instructions' => trim(
                    ($data['payment_method'] === 'mobile_money' ? Settings::get('mobile_money_details') : Settings::get('bank_details'))
                    . ' Reference: ' . $result['reference'] . '. ' . Settings::get('payment_instructions_note')
                ),
            ],
        ], 201);
    }

    public function productOrders(): void
    {
        $user = Auth::requireUser();
        $orders = Database::all('SELECT * FROM product_orders WHERE user_id = ? ORDER BY created_at DESC', [$user['id']]);
        foreach ($orders as &$order) {
            $order['items'] = Database::all(
                'SELECT oi.id, oi.product_id, oi.quantity, oi.unit_price, oi.total_price, p.name, p.image_url
                 FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id
                 WHERE oi.order_id = ?',
                [(int) $order['id']]
            );
            $order['reference'] = $order['order_number'];
            $order['currency'] = Settings::get('currency', 'RWF');
        }
        unset($order);
        Response::json($orders);
    }

    /** Printable invoice for course/service orders (?type=product for product orders). */
    public function invoice(array $params): void
    {
        $user = Auth::requireUser();
        $id = (int) $params['id'];
        $type = (string) Request::query('type', 'course');

        if ($type === 'product') {
            $order = Database::one('SELECT po.*, u.full_name, u.email, u.phone FROM product_orders po JOIN users u ON u.id = po.user_id WHERE po.id = ?', [$id]);
            if (!$order || !$this->mayView((int) $order['user_id'], $user)) {
                Response::notFound('Invoice not found.');
            }
            $items = Database::all(
                'SELECT oi.quantity, oi.unit_price, oi.total_price, p.name FROM order_items oi
                 LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?',
                [$id]
            );
            $invoice = [
                'reference' => $order['order_number'],
                'type' => 'Product order',
                'date' => $order['created_at'],
                'status' => $order['payment_status'],
                'customer' => $order['full_name'],
                'email' => $order['email'],
                'phone' => $order['phone'],
                'amount' => (float) $order['total_amount'],
                'lines' => array_map(static fn (array $i): array => [
                    'description' => (string) $i['name'],
                    'quantity' => (int) $i['quantity'],
                    'unit_price' => (float) $i['unit_price'],
                    'line_total' => (float) $i['total_price'],
                ], $items),
                'notes' => $order['shipping_address'],
            ];
        } else {
            $order = Database::one(
                'SELECT o.*, u.full_name, u.email, u.phone, c.title AS course_title, s.name AS service_name
                 FROM orders o JOIN users u ON u.id = o.user_id
                 LEFT JOIN courses c ON c.id = o.course_id LEFT JOIN services s ON s.id = o.service_id
                 WHERE o.id = ?',
                [$id]
            );
            if (!$order || !$this->mayView((int) $order['user_id'], $user)) {
                Response::notFound('Invoice not found.');
            }
            $invoice = [
                'reference' => $order['invoice_number'] ?: 'ORD-' . $order['id'],
                'type' => $order['order_type'] === 'course' ? 'Course enrollment' : 'Advisory engagement',
                'date' => $order['created_at'],
                'status' => $order['payment_status'],
                'customer' => $order['full_name'],
                'email' => $order['email'],
                'phone' => $order['phone'],
                'amount' => (float) $order['amount'],
                'lines' => [[
                    'description' => $order['course_title'] ?? $order['service_name'] ?? 'Institute order',
                    'quantity' => 1,
                    'unit_price' => (float) $order['amount'],
                    'line_total' => (float) $order['amount'],
                ]],
                'notes' => $order['customer_name'],
            ];
        }

        Response::html($this->renderInvoice($invoice));
    }

    /** @param array<string,mixed> $user */
    private function mayView(int $ownerId, array $user): bool
    {
        return $ownerId === $user['id'] || Auth::isStaff();
    }

    /** @param array<string,mixed> $invoice */
    private function renderInvoice(array $invoice): string
    {
        $e = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $currency = Settings::get('currency', 'RWF');
        $money = static fn (float $v): string => number_format($v, 0) . ' ' . $currency;
        $institution = Settings::get('institution_name', 'GLOBAL Institute');
        if ($institution === 'GIRA Institute') {
            $institution = 'GLOBAL Institute';
        }
        $fullName = Settings::get('institution_full_name', 'Global Institute of Research & Advisory');
        $paid = $invoice['status'] === 'paid' || $invoice['status'] === 'completed';

        $rows = '';
        foreach ($invoice['lines'] as $line) {
            $rows .= '<tr>'
                . '<td>' . $e($line['description']) . '</td>'
                . '<td class="num">' . (int) $line['quantity'] . '</td>'
                . '<td class="num">' . $e($money((float) $line['unit_price'])) . '</td>'
                . '<td class="num">' . $e($money((float) $line['line_total'])) . '</td>'
                . '</tr>';
        }

        return '<!doctype html><html lang="en"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>Invoice ' . $e($invoice['reference']) . ' — ' . $e($institution) . '</title>'
            . '<style>'
            . 'body{font-family:Inter,Segoe UI,Arial,sans-serif;color:#0b1d36;margin:0;background:#f5f7fb;padding:32px}'
            . '.sheet{max-width:820px;margin:0 auto;background:#fff;border:1px solid #dfe6f2;border-radius:12px;overflow:hidden}'
            . 'header{display:flex;justify-content:space-between;gap:24px;padding:32px;border-bottom:3px solid #d9a20b}'
            . 'h1{font-size:22px;margin:0 0 4px}h2{font-size:14px;letter-spacing:.14em;text-transform:uppercase;color:#44607f;margin:0}'
            . '.muted{color:#44607f;font-size:13px;margin:2px 0}'
            . 'section{padding:24px 32px}table{width:100%;border-collapse:collapse;font-size:14px}'
            . 'th,td{padding:10px 8px;border-bottom:1px solid #e8eef8;text-align:left}'
            . 'th{font-size:11px;text-transform:uppercase;letter-spacing:.08em;color:#44607f}.num{text-align:right}'
            . '.total{display:flex;justify-content:space-between;font-size:18px;font-weight:600;padding-top:16px}'
            . '.badge{display:inline-block;padding:4px 10px;border-radius:999px;font-size:12px;font-weight:600;text-transform:capitalize}'
            . '.paid{background:#e8f7ee;color:#146c3a}.pending{background:#fff5d6;color:#8e6106}'
            . 'footer{padding:20px 32px;background:#f3f6fb;color:#44607f;font-size:12px;line-height:1.6}'
            . '@media print{body{background:#fff;padding:0}.sheet{border:0}.no-print{display:none}}'
            . '</style></head><body><div class="sheet">'
            . '<header><div><img src="/logo-512.png" alt="" width="56" height="56" style="float:left;margin-right:12px">'
            . '<h1>' . $e($institution) . '</h1><h2>' . $e($fullName) . '</h2>'
            . '<p class="muted">' . $e(Settings::get('contact_email')) . ' · ' . $e(Settings::get('contact_phone')) . '</p>'
            . '<p class="muted">' . $e(Settings::get('contact_address')) . '</p></div>'
            . '<div style="text-align:right"><h1>Invoice</h1><p class="muted">' . $e($invoice['reference']) . '</p>'
            . '<p class="muted">' . $e(date('j M Y', strtotime((string) $invoice['date']))) . '</p>'
            . '<span class="badge ' . ($paid ? 'paid' : 'pending') . '">' . $e($invoice['status']) . '</span></div></header>'
            . '<section><h2>Billed to</h2><p><strong>' . $e($invoice['customer']) . '</strong><br>'
            . '<span class="muted">' . $e($invoice['email']) . '</span><br>'
            . '<span class="muted">' . $e($invoice['phone']) . '</span></p>'
            . '<p class="muted">' . $e($invoice['type']) . '</p></section>'
            . '<section><table><thead><tr><th>Description</th><th class="num">Qty</th><th class="num">Unit</th><th class="num">Amount</th></tr></thead>'
            . '<tbody>' . $rows . '</tbody></table>'
            . '<div class="total"><span>Total due</span><span>' . $e($money((float) $invoice['amount'])) . '</span></div></section>'
            . '<footer>Payment instructions: ' . $e(Settings::get('mobile_money_details')) . '<br>'
            . $e(Settings::get('bank_details')) . '<br>'
            . 'This invoice was generated by the GLOBAL Institute platform. Keep the reference number on every payment. '
            . 'Use your browser\'s print function to save this invoice as a PDF.</footer>'
            . '</div></body></html>';
    }
}
