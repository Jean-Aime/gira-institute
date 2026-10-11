export interface Course {
  id: number
  title: string
  description: string
  detailed_description: string | null
  price: number
  image_url: string | null
  duration: string | null
  course_level: string | null
  delivery_mode: string | null
  category_name: string | null
  student_count: number
  learning_objectives: string[] | null
  prerequisites: string | null
  target_audience: string | null
  max_students: number | null
}

export interface Chapter {
  id: number
  chapter_number: number
  title: string
  description: string | null
  lesson_count: number
}

export interface CourseDetailResponse {
  course: Course
  chapters: Chapter[]
  is_enrolled: boolean
  enrollment_status: 'pending' | 'active' | 'completed' | null
}

export interface Category {
  id: number
  name: string
}

export interface CoursesResponse {
  courses: Course[]
  categories: Category[]
  levels: string[]
  deliveries: string[]
  total: number
  page: number
  pages: number
}
