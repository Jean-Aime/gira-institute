/*
# Correct service request urgency validation

1. Change
- Replace the urgency check on `service_requests` so the accepted values are `urgent`, `high`, `standard`, and `flexible`.

2. Data safety
- No rows are deleted or changed. This only corrects the validation rule for future submissions.

3. Security
- Row-level security and grants are unchanged.
*/

ALTER TABLE service_requests DROP CONSTRAINT IF EXISTS service_requests_urgency_check;
ALTER TABLE service_requests ADD CONSTRAINT service_requests_urgency_check CHECK (urgency IN ('urgent', 'high', 'standard', 'flexible'));
