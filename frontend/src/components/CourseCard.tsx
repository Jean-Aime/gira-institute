import { BACKEND_ROOT } from '@/api/config'
import { useNavigate } from 'react-router-dom'
import type { Course } from '@/types/Course'

const BACKEND = BACKEND_ROOT

export default function CourseCard({ course }: { course: Course }) {
  const navigate = useNavigate()
  const imageUrl = course.image_url
    ? `${BACKEND}/${course.image_url.replace(/^\//, '')}`
    : null

  return (
    <div
      onClick={() => navigate(`/courses/${course.id}`)}
      className="group bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden cursor-pointer hover:shadow-xl hover:-translate-y-1.5 transition-all duration-300"
    >
      <div className="relative overflow-hidden h-48">
        {imageUrl ? (
          <img
            src={imageUrl}
            alt={course.title}
            className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
          />
        ) : (
          <div className="w-full h-full bg-gradient-to-br from-primary-600 to-indigo-600 flex items-center justify-center">
            <span className="text-white text-4xl">🎓</span>
          </div>
        )}
        {course.course_level && (
          <span className="absolute top-3 left-3 text-xs font-semibold bg-white/90 backdrop-blur-sm text-gray-700 px-2.5 py-1 rounded-full shadow-sm">
            {course.course_level}
          </span>
        )}
      </div>

      <div className="p-5">
        {course.category_name && (
          <span className="inline-block text-xs font-semibold text-primary-600 bg-primary-50 px-2.5 py-1 rounded-full mb-2">
            {course.category_name}
          </span>
        )}

        <h3 className="font-bold text-gray-900 text-base leading-snug mb-2 line-clamp-2 group-hover:text-primary-700 transition-colors">
          {course.title}
        </h3>

        <p className="text-gray-400 text-sm mb-4 line-clamp-2 leading-relaxed">{course.description}</p>

        <div className="flex items-center justify-between pt-3 border-t border-gray-50">
          <span className="text-primary-700 font-extrabold text-lg">
            RWF {course.price.toLocaleString()}
          </span>
          <span className="text-gray-400 text-xs flex items-center gap-1">
            👥 {course.student_count.toLocaleString()}
          </span>
        </div>
      </div>
    </div>
  )
}
