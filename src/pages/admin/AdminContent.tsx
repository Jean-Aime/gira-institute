import { Link, useLocation } from 'react-router-dom';
import { Settings2 } from 'lucide-react';
import { AdminResourcePage } from '../../components/AdminResourcePage';
import { Button } from '../../components/ui';

export function AdminCoursesPage() {
  const location = useLocation();
  const base = location.pathname.startsWith('/manager') ? '/manager' : '/admin';
  return (
    <AdminResourcePage
      resource="courses"
      title="Courses"
      description="Create and publish programmes. Use the builder for chapters, lessons and assessments."
      createLabel="Create course"
      columns={['id', 'title', 'delivery_mode', 'price', 'is_active', 'is_featured']}
      extraActions={(row) => (
        <Link to={`${base}/courses/${row.slug ?? row.id}`}>
          <Button size="sm" variant="secondary">
            <Settings2 className="h-3.5 w-3.5" /> Build
          </Button>
        </Link>
      )}
    />
  );
}

export function AdminCategoriesPage() {
  return <AdminResourcePage resource="categories" title="Course categories" description="Categories used by the training catalogue." createLabel="Add category" columns={['id', 'name', 'is_active']} />;
}

export function AdminServiceCategoriesPage() {
  return <AdminResourcePage resource="service-categories" title="Service categories" description="Grouping used by the advisory services catalogue." createLabel="Add service category" columns={['id', 'name', 'display_order', 'is_active']} />;
}

export function AdminServicesPage() {
  return (
    <AdminResourcePage
      resource="services"
      title="Advisory services"
      description="Publish research and advisory service offerings, their scope and pricing guidance."
      createLabel="Add service"
      columns={['id', 'name', 'subservice_name', 'base_price', 'delivery_method', 'is_active']}
    />
  );
}

export function AdminProductsPage() {
  return (
    <AdminResourcePage
      resource="products"
      title="Products"
      description="Institutional store inventory, pricing and availability."
      createLabel="Add product"
      columns={['id', 'name', 'category', 'price', 'stock_quantity', 'is_active']}
    />
  );
}

export function AdminPublicationsPage() {
  return (
    <AdminResourcePage
      resource="publications"
      title="Publications"
      description="Research, news, event records and commentary published on the website."
      createLabel="New publication"
      columns={['id', 'title', 'category', 'is_published', 'is_featured', 'created_at']}
    />
  );
}

export function AdminBannersPage() {
  return (
    <AdminResourcePage
      resource="banners"
      title="Homepage banners"
      description="Manage the two homepage promotional banners. Use 800 × 99 px images, set optional links, and control display order."
      createLabel="Add banner"
      columns={['id', 'title', 'is_active', 'display_order', 'image_path']}
      maxRecords={2}
    />
  );
}

export function AdminTeamPage() {
  return <AdminResourcePage resource="team" title="Team" description="Faculty and advisory leadership profiles shown on the public site." createLabel="Add team member" columns={['id', 'name', 'position', 'is_active', 'display_order']} />;
}

export function AdminVideosPage() {
  return <AdminResourcePage resource="videos" title="Videos" description="Institutional video content used across the website." createLabel="Add video" columns={['id', 'title', 'is_active', 'display_order']} />;
}

export function AdminZoomPage() {
  return (
    <AdminResourcePage
      resource="zoom"
      title="Zoom schedule"
      description="Schedule live classes. Enrolled students receive portal invitations; email delivery requires SMTP configuration."
      createLabel="Schedule class"
      columns={['id', 'title', 'course_id', 'scheduled_datetime', 'invited', 'is_active']}
    />
  );
}

export function AdminResourcesPage() {
  return (
    <AdminResourcePage
      resource="resources"
      title="Student resources"
      description="Distribute documents, videos and links to individual students with read tracking."
      createLabel="Share resource"
      columns={['id', 'title', 'student_name', 'resource_type', 'is_read', 'created_at']}
    />
  );
}

export function AdminResourceHelp() {
  return (
    <p className="text-xs text-navy-400">
      Content modules are permission-controlled. Records referenced by orders, enrollments or requests are archived rather than deleted.
    </p>
  );
}
