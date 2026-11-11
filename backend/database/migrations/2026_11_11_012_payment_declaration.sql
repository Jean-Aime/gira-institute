-- Manual (offline) payment hand-off between student and staff.
--
-- The student pays by Mobile Money or bank transfer, then reports the transfer
-- reference on the order. `payment_declared_at` marks that report so staff can
-- open a queue ordered by who is waiting longest, instead of scanning every
-- order. Reference, payer details and paid date are stored in the existing
-- transaction_id / payment_details / offline_payment_date columns.
ALTER TABLE `orders`
  ADD COLUMN `payment_declared_at` timestamp NULL DEFAULT NULL AFTER `offline_payment_date`,
  ADD KEY `idx_orders_payment_queue` (`payment_status`, `payment_declared_at`);
