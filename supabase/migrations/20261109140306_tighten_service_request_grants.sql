/*
# Tighten service request table privileges

1. Security change
- Remove inherited broad table privileges from `anon` and `authenticated` on `service_requests` and `service_request_updates`.
- Grant only the exact read and write operations required by the authenticated request workflow.

2. Allowed operations
- Authenticated users can read requests and updates permitted by row-level policies.
- Authenticated users can submit requests using only the client-editable request columns.
- Managers and administrators can update workflow fields through the existing policy.
- Managers and administrators can add request updates through the existing policy.
- Anonymous users cannot access either table.

3. Data safety
- No rows or columns are changed.
*/

REVOKE ALL ON service_requests FROM anon, authenticated;
REVOKE ALL ON service_request_updates FROM anon, authenticated;

GRANT SELECT ON service_requests TO authenticated;
GRANT INSERT (service_id, project_title, project_description, requirements, urgency, budget_range, expected_deadline, contact_preference) ON service_requests TO authenticated;
GRANT UPDATE (status, assigned_to, updated_at) ON service_requests TO authenticated;

GRANT SELECT ON service_request_updates TO authenticated;
GRANT INSERT (service_request_id, message, status) ON service_request_updates TO authenticated;
