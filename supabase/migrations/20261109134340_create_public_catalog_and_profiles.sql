/*
# Public catalog, contact inbox, and member profiles

Plain-English summary
This migration creates the database tables behind the public GIRA Institute website: course and service
categories, courses, advisory services, store products, publications, a contact message inbox, and a
profile record for every registered account. It also loads sample catalog content so the pages have
something to show. The sample content is placeholder material and should be replaced with official content.

1. New Tables
- `course_categories`, `courses`: course catalog with level, delivery mode, price, and publication flag.
- `service_categories`, `services`: research and advisory services with features and requirements.
- `product_categories`, `products`: online store catalog with price and stock quantity.
- `publications`: news, research, events, and articles.
- `contact_messages`: messages submitted through the public contact form.
- `profiles`: one row per account with full name, email, and role (student, manager, administrator).

2. Modified Tables
- None. All tables are new.

3. Security
- Row level security is enabled on every table.
- Public catalog tables are readable by visitors (anon) and signed-in users, but only published rows are visible for courses, services, products, and publications.
- `contact_messages` accepts inserts from visitors but is never readable through the public API. Staff will read it through the administrator portal.
- `profiles` is readable and updatable only by its owner. Only the full name column can be changed by the owner; the role column cannot be changed by users.
- A trigger creates a profile automatically when an account is registered. Its function is not callable by any API role.

4. Important Notes
- Stock quantity is stored on the product row for now. Inventory history will be added with the order workflow.
- Prices are stored as decimal amounts in the currency code on each row. Sample prices are placeholders.
- Sample content uses placeholder titles and text. It is safe to edit or delete from the database.
*/

CREATE TABLE IF NOT EXISTS course_categories (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  name text NOT NULL,
  slug text NOT NULL UNIQUE,
  description text,
  sort_order integer NOT NULL DEFAULT 0,
  created_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS courses (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  slug text NOT NULL UNIQUE,
  title text NOT NULL,
  summary text NOT NULL DEFAULT '',
  description text NOT NULL DEFAULT '',
  category_id uuid NOT NULL REFERENCES course_categories(id) ON DELETE RESTRICT,
  level text NOT NULL CHECK (level IN ('beginner', 'intermediate', 'advanced')),
  delivery_mode text NOT NULL CHECK (delivery_mode IN ('online', 'physical', 'hybrid')),
  price numeric(12, 2) NOT NULL DEFAULT 0 CHECK (price >= 0),
  currency text NOT NULL DEFAULT 'USD',
  image_url text,
  learning_objectives text[] NOT NULL DEFAULT '{}',
  is_published boolean NOT NULL DEFAULT false,
  is_featured boolean NOT NULL DEFAULT false,
  created_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS idx_courses_category_id ON courses(category_id);

CREATE TABLE IF NOT EXISTS service_categories (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  name text NOT NULL,
  slug text NOT NULL UNIQUE,
  description text,
  sort_order integer NOT NULL DEFAULT 0,
  created_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS services (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  slug text NOT NULL UNIQUE,
  title text NOT NULL,
  summary text NOT NULL DEFAULT '',
  description text NOT NULL DEFAULT '',
  category_id uuid NOT NULL REFERENCES service_categories(id) ON DELETE RESTRICT,
  features text[] NOT NULL DEFAULT '{}',
  requirements text NOT NULL DEFAULT '',
  price_from numeric(12, 2) CHECK (price_from IS NULL OR price_from >= 0),
  currency text NOT NULL DEFAULT 'USD',
  image_url text,
  is_published boolean NOT NULL DEFAULT false,
  created_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS idx_services_category_id ON services(category_id);

CREATE TABLE IF NOT EXISTS product_categories (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  name text NOT NULL,
  slug text NOT NULL UNIQUE,
  description text,
  sort_order integer NOT NULL DEFAULT 0,
  created_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS products (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  slug text NOT NULL UNIQUE,
  name text NOT NULL,
  description text NOT NULL DEFAULT '',
  category_id uuid NOT NULL REFERENCES product_categories(id) ON DELETE RESTRICT,
  price numeric(12, 2) NOT NULL CHECK (price >= 0),
  currency text NOT NULL DEFAULT 'USD',
  stock_quantity integer NOT NULL DEFAULT 0 CHECK (stock_quantity >= 0),
  image_url text,
  is_published boolean NOT NULL DEFAULT false,
  created_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS idx_products_category_id ON products(category_id);

CREATE TABLE IF NOT EXISTS publications (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  slug text NOT NULL UNIQUE,
  title text NOT NULL,
  kind text NOT NULL CHECK (kind IN ('news', 'research', 'event', 'article')),
  excerpt text NOT NULL DEFAULT '',
  body text NOT NULL DEFAULT '',
  cover_image_url text,
  published_at timestamptz NOT NULL DEFAULT now(),
  is_published boolean NOT NULL DEFAULT false,
  created_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS contact_messages (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  name text NOT NULL CHECK (char_length(name) BETWEEN 1 AND 120),
  email text NOT NULL CHECK (char_length(email) BETWEEN 3 AND 254 AND email LIKE '%_@_%.__%'),
  subject text NOT NULL CHECK (char_length(subject) BETWEEN 1 AND 200),
  message text NOT NULL CHECK (char_length(message) BETWEEN 1 AND 5000),
  is_read boolean NOT NULL DEFAULT false,
  created_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS profiles (
  id uuid PRIMARY KEY REFERENCES auth.users(id) ON DELETE CASCADE,
  email text NOT NULL,
  full_name text NOT NULL DEFAULT '',
  role text NOT NULL DEFAULT 'student' CHECK (role IN ('student', 'manager', 'administrator')),
  created_at timestamptz NOT NULL DEFAULT now(),
  updated_at timestamptz NOT NULL DEFAULT now()
);

ALTER TABLE course_categories ENABLE ROW LEVEL SECURITY;
ALTER TABLE courses ENABLE ROW LEVEL SECURITY;
ALTER TABLE service_categories ENABLE ROW LEVEL SECURITY;
ALTER TABLE services ENABLE ROW LEVEL SECURITY;
ALTER TABLE product_categories ENABLE ROW LEVEL SECURITY;
ALTER TABLE products ENABLE ROW LEVEL SECURITY;
ALTER TABLE publications ENABLE ROW LEVEL SECURITY;
ALTER TABLE contact_messages ENABLE ROW LEVEL SECURITY;
ALTER TABLE profiles ENABLE ROW LEVEL SECURITY;

GRANT SELECT ON course_categories, service_categories, product_categories TO anon, authenticated;
GRANT SELECT ON courses, services, products, publications TO anon, authenticated;
GRANT INSERT ON contact_messages TO anon, authenticated;
GRANT SELECT ON profiles TO authenticated;
GRANT UPDATE (full_name) ON profiles TO authenticated;

DROP POLICY IF EXISTS "public_select_course_categories" ON course_categories;
CREATE POLICY "public_select_course_categories" ON course_categories FOR SELECT
  TO anon, authenticated USING (true);

DROP POLICY IF EXISTS "public_select_published_courses" ON courses;
CREATE POLICY "public_select_published_courses" ON courses FOR SELECT
  TO anon, authenticated USING (is_published);

DROP POLICY IF EXISTS "public_select_service_categories" ON service_categories;
CREATE POLICY "public_select_service_categories" ON service_categories FOR SELECT
  TO anon, authenticated USING (true);

DROP POLICY IF EXISTS "public_select_published_services" ON services;
CREATE POLICY "public_select_published_services" ON services FOR SELECT
  TO anon, authenticated USING (is_published);

DROP POLICY IF EXISTS "public_select_product_categories" ON product_categories;
CREATE POLICY "public_select_product_categories" ON product_categories FOR SELECT
  TO anon, authenticated USING (true);

DROP POLICY IF EXISTS "public_select_published_products" ON products;
CREATE POLICY "public_select_published_products" ON products FOR SELECT
  TO anon, authenticated USING (is_published);

DROP POLICY IF EXISTS "public_select_published_publications" ON publications;
CREATE POLICY "public_select_published_publications" ON publications FOR SELECT
  TO anon, authenticated USING (is_published);

DROP POLICY IF EXISTS "public_insert_contact_messages" ON contact_messages;
CREATE POLICY "public_insert_contact_messages" ON contact_messages FOR INSERT
  TO anon, authenticated WITH CHECK (is_read = false);

DROP POLICY IF EXISTS "select_own_profile" ON profiles;
CREATE POLICY "select_own_profile" ON profiles FOR SELECT
  TO authenticated USING (auth.uid() = id);

DROP POLICY IF EXISTS "update_own_profile" ON profiles;
CREATE POLICY "update_own_profile" ON profiles FOR UPDATE
  TO authenticated USING (auth.uid() = id) WITH CHECK (auth.uid() = id);

CREATE OR REPLACE FUNCTION public.handle_new_user()
RETURNS trigger
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public
AS $$
BEGIN
  INSERT INTO public.profiles (id, email, full_name)
  VALUES (NEW.id, COALESCE(NEW.email, ''), COALESCE(NEW.raw_user_meta_data->>'full_name', ''))
  ON CONFLICT (id) DO NOTHING;
  RETURN NEW;
END;
$$;

REVOKE EXECUTE ON FUNCTION public.handle_new_user() FROM PUBLIC, anon, authenticated;

DROP TRIGGER IF EXISTS on_auth_user_created ON auth.users;
CREATE TRIGGER on_auth_user_created
  AFTER INSERT ON auth.users
  FOR EACH ROW EXECUTE FUNCTION public.handle_new_user();

INSERT INTO course_categories (name, slug, description, sort_order) VALUES
  ('Research Methods', 'research-methods', 'Design, conduct, and evaluate rigorous research.', 1),
  ('Leadership and Management', 'leadership-management', 'Lead organizations through change and complexity.', 2),
  ('Data and Digital Skills', 'data-digital-skills', 'Turn data into evidence for decisions.', 3),
  ('Policy and Governance', 'policy-governance', 'Analyze and shape public policy.', 4)
ON CONFLICT (slug) DO NOTHING;

INSERT INTO courses (slug, title, summary, description, category_id, level, delivery_mode, price, image_url, learning_objectives, is_published, is_featured)
VALUES
  ('applied-research-fundamentals', 'Fundamentals of Applied Research',
   'A practical introduction to designing and reporting research.',
   'This foundation course walks through research questions, literature review, study design, data collection, and clear reporting for professional audiences.',
   (SELECT id FROM course_categories WHERE slug = 'research-methods'), 'beginner', 'online', 120.00,
   'https://images.pexels.com/photos/8197551/pexels-photo-8197551.jpeg?auto=compress&cs=tinysrgb&h=650&w=940',
   ARRAY['Frame a researchable question', 'Design a sound study', 'Write a clear research summary'], true, true),
  ('strategic-leadership-institutions', 'Strategic Leadership for Institutions',
   'Leadership practice for senior managers of public and private institutions.',
   'An advanced program on strategy, governance, stakeholder engagement, and leading institutional change.',
   (SELECT id FROM course_categories WHERE slug = 'leadership-management'), 'advanced', 'hybrid', 350.00,
   'https://images.pexels.com/photos/7433824/pexels-photo-7433824.jpeg?auto=compress&cs=tinysrgb&h=650&w=940',
   ARRAY['Build a strategic plan', 'Lead stakeholder engagement', 'Govern institutional change'], true, true),
  ('data-literacy-decision-makers', 'Data Literacy for Decision Makers',
   'Read, question, and communicate data with confidence.',
   'Learn the core concepts of data quality, descriptive statistics, dashboards, and evidence-based decision making.',
   (SELECT id FROM course_categories WHERE slug = 'data-digital-skills'), 'intermediate', 'online', 220.00,
   'https://images.pexels.com/photos/7580792/pexels-photo-7580792.jpeg?auto=compress&cs=tinysrgb&h=650&w=940',
   ARRAY['Interpret core statistics', 'Assess data quality', 'Present findings with charts'], true, false),
  ('public-policy-analysis', 'Public Policy Analysis',
   'Assess policy options using evidence and stakeholder perspectives.',
   'A structured approach to problem definition, option appraisal, impact assessment, and policy briefing.',
   (SELECT id FROM course_categories WHERE slug = 'policy-governance'), 'intermediate', 'online', 260.00,
   'https://images.pexels.com/photos/159866/books-book-pages-read-literature-159866.jpeg?auto=compress&cs=tinysrgb&h=650&w=940',
   ARRAY['Define a policy problem', 'Compare policy options', 'Write a policy brief'], true, false)
ON CONFLICT (slug) DO NOTHING;

INSERT INTO service_categories (name, slug, description, sort_order) VALUES
  ('Research Services', 'research-services', 'Evidence generation, evaluation, and measurement.', 1),
  ('Advisory Services', 'advisory-services', 'Strategy, governance, and operational advice.', 2),
  ('Institutional Development', 'institutional-development', 'Capacity building for organizations and teams.', 3)
ON CONFLICT (slug) DO NOTHING;

INSERT INTO services (slug, title, summary, description, category_id, features, requirements, price_from, image_url, is_published)
VALUES
  ('policy-impact-assessment', 'Policy Impact Assessment',
   'Measure the likely effects of a policy before or after implementation.',
   'Our research team designs and runs a structured assessment, combining documentary review, data analysis, and stakeholder consultation.',
   (SELECT id FROM service_categories WHERE slug = 'research-services'),
   ARRAY['Evidence review', 'Stakeholder consultation', 'Written impact report'],
   'Brief describing the policy, the decision timeline, and available data.', 1500.00,
   'https://images.pexels.com/photos/15831822/pexels-photo-15831822.jpeg?auto=compress&cs=tinysrgb&h=650&w=940', true),
  ('organizational-strategy-advisory', 'Organizational Strategy Advisory',
   'Clarify direction, priorities, and the path to measurable results.',
   'We work alongside leadership teams to define strategy, test assumptions, and set implementation milestones.',
   (SELECT id FROM service_categories WHERE slug = 'advisory-services'),
   ARRAY['Strategy workshops', 'Priority setting', 'Implementation roadmap'],
   'Organization overview, current strategy documents, and leadership contact.', 2500.00,
   'https://images.pexels.com/photos/36765719/pexels-photo-36765719.jpeg?auto=compress&cs=tinysrgb&h=650&w=940', true),
  ('monitoring-evaluation-framework', 'Monitoring and Evaluation Framework',
   'Build indicators and systems that show whether programs are working.',
   'We design indicators, data collection tools, and reporting cycles that fit your program and budget.',
   (SELECT id FROM service_categories WHERE slug = 'research-services'),
   ARRAY['Indicator design', 'Data tools', 'Reporting calendar'],
   'Program logic or project plan and reporting requirements.', 1800.00,
   'https://images.pexels.com/photos/33175656/pexels-photo-33175656.jpeg?auto=compress&cs=tinysrgb&h=650&w=940', true),
  ('institutional-capacity-building', 'Institutional Capacity Building',
   'Strengthen the skills and systems your team needs to deliver.',
   'Tailored training and coaching programs for institutions that want durable capability, not one-off workshops.',
   (SELECT id FROM service_categories WHERE slug = 'institutional-development'),
   ARRAY['Needs assessment', 'Tailored training', 'Coaching and follow-up'],
   'Staff roles, capacity goals, and preferred delivery format.', 3000.00,
   'https://images.pexels.com/photos/9275222/pexels-photo-9275222.jpeg?auto=compress&cs=tinysrgb&h=650&w=940', true)
ON CONFLICT (slug) DO NOTHING;

INSERT INTO product_categories (name, slug, description, sort_order) VALUES
  ('Publications and Books', 'publications-books', 'Handbooks and reference works.', 1),
  ('Learning Materials', 'learning-materials', 'Workbooks and templates for learners.', 2),
  ('Institutional Merchandise', 'institutional-merchandise', 'GIRA Institute branded items.', 3)
ON CONFLICT (slug) DO NOTHING;

INSERT INTO products (slug, name, description, category_id, price, stock_quantity, image_url, is_published)
VALUES
  ('applied-research-handbook', 'Applied Research Handbook',
   'A printed handbook covering research design, ethics, and reporting.',
   (SELECT id FROM product_categories WHERE slug = 'publications-books'), 35.00, 40,
   'https://images.pexels.com/photos/159866/books-book-pages-read-literature-159866.jpeg?auto=compress&cs=tinysrgb&h=650&w=940', true),
  ('leadership-workbook', 'Leadership Workbook',
   'Guided exercises and reflection prompts for managers and executives.',
   (SELECT id FROM product_categories WHERE slug = 'learning-materials'), 22.00, 25,
   'https://images.pexels.com/photos/5912280/pexels-photo-5912280.jpeg?auto=compress&cs=tinysrgb&h=650&w=940', true),
  ('policy-brief-template-pack', 'Policy Brief Template Pack',
   'Editable templates for writing clear and persuasive policy briefs.',
   (SELECT id FROM product_categories WHERE slug = 'learning-materials'), 15.00, 0,
   'https://images.pexels.com/photos/5912284/pexels-photo-5912284.jpeg?auto=compress&cs=tinysrgb&h=650&w=940', true),
  ('gira-institute-notebook', 'GIRA Institute Notebook',
   'A hardcover notebook for research notes and meeting records.',
   (SELECT id FROM product_categories WHERE slug = 'institutional-merchandise'), 8.00, 100,
   'https://images.pexels.com/photos/37793421/pexels-photo-37793421.jpeg?auto=compress&cs=tinysrgb&h=650&w=940', true)
ON CONFLICT (slug) DO NOTHING;

INSERT INTO publications (slug, title, kind, excerpt, body, cover_image_url, published_at, is_published)
VALUES
  ('institute-launches-research-programme', 'GIRA Institute Launches Its Research Programme', 'news',
   'The institute opens its first cohort of applied research training.',
   'GIRA Institute has opened enrollment for its applied research training program.' || E'\n\n' || 'The program is designed for practitioners who need to produce credible evidence for their organizations.',
   'https://images.pexels.com/photos/8533136/pexels-photo-8533136.jpeg?auto=compress&cs=tinysrgb&h=650&w=940',
   '2026-10-01T09:00:00Z', true),
  ('evidence-based-policy-making', 'Evidence-Based Policy Making in Practice', 'article',
   'Notes on bridging the gap between research and public decisions.',
   'Policy decisions improve when evidence is presented clearly, early, and in forms decision makers can use.' || E'\n\n' || 'This article outlines practical steps for producing briefs that inform choices.',
   'https://images.pexels.com/photos/8199134/pexels-photo-8199134.jpeg?auto=compress&cs=tinysrgb&h=650&w=940',
   '2026-09-15T09:00:00Z', true),
  ('annual-research-forum', 'Annual Research and Advisory Forum', 'event',
   'A gathering of researchers, practitioners, and institutional leaders.',
   'The forum brings together contributors from research, education, and advisory practice to share methods and results.',
   'https://images.pexels.com/photos/9275222/pexels-photo-9275222.jpeg?auto=compress&cs=tinysrgb&h=650&w=940',
   '2026-11-20T09:00:00Z', true),
  ('data-for-institutions-brief', 'Data for Institutions: A Research Brief', 'research',
   'A short brief on building reliable data practices inside institutions.',
   'Reliable data practices start with clear definitions, accountable owners, and regular quality checks.' || E'\n\n' || 'This brief summarizes the core practices that institutions can adopt immediately.',
   'https://images.pexels.com/photos/7580792/pexels-photo-7580792.jpeg?auto=compress&cs=tinysrgb&h=650&w=940',
   '2026-08-02T09:00:00Z', true)
ON CONFLICT (slug) DO NOTHING;
