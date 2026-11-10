/*
# Create authenticated service request workflow

Plain-English summary
This migration adds the first complete client-side workflow for requesting GIRA Institute services. A signed-in client can submit a structured project brief, receive a reference code, and view the request status and staff updates in their portal. Staff roles can review all requests and update workflow fields without allowing clients to change protected status or ownership values.

1. New Tables
- `service_requests`: one project brief per submitted request, including the selected service, title, description, requirements, urgency, budget range, deadline, contact preference, reference code, workflow status, and timestamps.
- `service_request_updates`: a private timeline for staff messages and status explanations attached to a request.

2. Security
- Both tables have row level security enabled.
- Clients can create requests only for themselves; ownership is filled by the database from `auth.uid()` and cannot be forged by the browser.
- Clients can read only their own requests and their own request updates.
- Managers and administrators can read all requests and updates and can update request workflow fields or add updates.
- Clients cannot change status, assignment, reference codes, ownership, or audit timestamps.
- The API receives only the client-editable columns for inserts.

3. Validation and integrity
- A request must reference a published service.
- Text fields have bounded lengths and deadlines cannot be earlier than the submission date.
- Urgency and contact preference use controlled values.
- A unique human-readable reference code is generated in the database.

4. Important notes
- File attachments are intentionally not accepted in this first workflow. A private upload bucket and signed-download delivery will be added with the staff document workflow rather than exposing public files.
- Payment is not created by this migration. Payment status will be added when the service payment workflow is implemented.
*/

CREATE TABLE IF NOT EXISTS service_requests (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  user_id uuid NOT NULL DEFAULT auth.uid() REFERENCES auth.users(id) ON DELETE CASCADE,
  service_id uuid NOT NULL REFERENCES services(id) ON DELETE RESTRICT,
  reference_code text NOT NULL UNIQUE DEFAULT ('REQ-' || upper(substr(replace(gen_random_uuid()::text, '-', ''), 1, 10))),
  project_title text NOT NULL CHECK (char_length(project_title) BETWEEN 3 AND 160),
  project_description text NOT NULL CHECK (char_length(project_description) BETWEEN 20 AND 10000),
  requirements text NOT NULL CHECK (char_length(requirements) BETWEEN 3 AND 5000),
  urgency text NOT NULL DEFAULT 'standard' CHECK (urgency IN ('urgent', 'high', 'standard', ' flexible')),
  budget_range text NOT NULL CHECK (char_length(budget_range) BETWEEN 2 AND 120),
  expected_deadline date,
  contact_preference text NOT NULL DEFAULT 'email' CHECK (contact_preference IN ('email', 'phone', 'either')),
  status text NOT NULL DEFAULT 'submitted' CHECK (status IN ('submitted', 'under_review', 'awaiting_information', 'proposal_sent', 'in_progress', 'completed', 'closed')),
  assigned_to uuid REFERENCES auth.users(id) ON DELETE SET NULL,
  submitted_at timestamptz NOT NULL DEFAULT now(),
  updated_at timestamptz NOT NULL DEFAULT now(),
  CONSTRAINT service_request_deadline_valid CHECK (expected_deadline IS NULL OR expected_deadline >= submitted_at::date)
);
CREATE INDEX IF NOT EXISTS idx_service_requests_user_id ON service_requests(user_id);
CREATE INDEX IF NOT EXISTS idx_service_requests_status ON service_requests(status);
CREATE INDEX IF NOT EXISTS idx_service_requests_service_id ON service_requests(service_id);

CREATE TABLE IF NOT EXISTS service_request_updates (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  service_request_id uuid NOT NULL REFERENCES service_requests(id) ON DELETE CASCADE,
  author_id uuid NOT NULL DEFAULT auth.uid() REFERENCES auth.users(id) ON DELETE CASCADE,
  message text NOT NULL CHECK (char_length(message) BETWEEN 1 AND 5000),
  status text CHECK (status IS NULL OR status IN ('submitted', 'under_review', 'awaiting_information', 'proposal_sent', 'in_progress', 'completed', 'closed')),
  created_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS idx_service_request_updates_request_id ON service_request_updates(service_request_id, created_at);

ALTER TABLE service_requests ENABLE ROW LEVEL SECURITY;
ALTER TABLE service_request_updates ENABLE ROW LEVEL SECURITY;

GRANT SELECT ON service_requests, service_request_updates TO authenticated;
GRANT INSERT (service_id, project_title, project_description, requirements, urgency, budget_range, expected_deadline, contact_preference) ON service_requests TO authenticated;
GRANT UPDATE (status, assigned_to, updated_at) ON service_requests TO authenticated;
GRANT INSERT (service_request_id, message, status) ON service_request_updates TO authenticated;

DROP POLICY IF EXISTS "clients_select_own_service_requests" ON service_requests;
CREATE POLICY "clients_select_own_service_requests" ON service_requests FOR SELECT
  TO authenticated
  USING (auth.uid() = user_id OR EXISTS (SELECT 1 FROM profiles WHERE profiles.id = auth.uid() AND profiles.role IN ('manager', 'administrator')));

DROP POLICY IF EXISTS "clients_insert_own_service_requests" ON service_requests;
CREATE POLICY "clients_insert_own_service_requests" ON service_requests FOR INSERT
  TO authenticated
  WITH CHECK (
    auth.uid() = user_id
    AND EXISTS (SELECT 1 FROM services WHERE services.id = service_id AND services.is_published = true)
  );

DROP POLICY IF EXISTS "staff_update_service_requests" ON service_requests;
CREATE POLICY "staff_update_service_requests" ON service_requests FOR UPDATE
  TO authenticated
  USING (EXISTS (SELECT 1 FROM profiles WHERE profiles.id = auth.uid() AND profiles.role IN ('manager', 'administrator')))
  WITH CHECK (EXISTS (SELECT 1 FROM profiles WHERE profiles.id = auth.uid() AND profiles.role IN ('manager', 'administrator')));

DROP POLICY IF EXISTS "clients_select_own_service_request_updates" ON service_request_updates;
CREATE POLICY "clients_select_own_service_request_updates" ON service_request_updates FOR SELECT
  TO authenticated
  USING (
    EXISTS (
      SELECT 1 FROM service_requests
      WHERE service_requests.id = service_request_updates.service_request_id
      AND (service_requests.user_id = auth.uid() OR EXISTS (SELECT 1 FROM profiles WHERE profiles.id = auth.uid() AND profiles.role IN ('manager', 'administrator')))
    )
  );

DROP POLICY IF EXISTS "staff_insert_service_request_updates" ON service_request_updates;
CREATE POLICY "staff_insert_service_request_updates" ON service_request_updates FOR INSERT
  TO authenticated
  WITH CHECK (
    EXISTS (SELECT 1 FROM profiles WHERE profiles.id = auth.uid() AND profiles.role IN ('manager', 'administrator'))
    AND author_id = auth.uid()
    AND EXISTS (SELECT 1 FROM service_requests WHERE service_requests.id = service_request_id)
  );
