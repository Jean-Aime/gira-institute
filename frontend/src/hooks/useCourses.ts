import { useState, useEffect } from 'react'
import { fetchCourses } from '@/api/courses'
import type { Course, Category } from '@/types/Course'

export interface CourseFilters {
  category: number
  search: string
  page: number
  level: string
  delivery: string
  min_price: number
  max_price: number
}

interface UseCourses {
  courses: Course[]
  categories: Category[]
  levels: string[]
  deliveries: string[]
  total: number
  pages: number
  loading: boolean
  error: string | null
}

export function useCourses(filters: CourseFilters): UseCourses {
  const [courses,    setCourses]    = useState<Course[]>([])
  const [categories, setCategories] = useState<Category[]>([])
  const [levels,     setLevels]     = useState<string[]>([])
  const [deliveries, setDeliveries] = useState<string[]>([])
  const [total,      setTotal]      = useState(0)
  const [pages,      setPages]      = useState(1)
  const [loading,    setLoading]    = useState(true)
  const [error,      setError]      = useState<string | null>(null)

  useEffect(() => {
    let cancelled = false
    setLoading(true)
    setError(null)

    fetchCourses({
      category:  filters.category  || undefined,
      search:    filters.search    || undefined,
      page:      filters.page,
      level:     filters.level     || undefined,
      delivery:  filters.delivery  || undefined,
      min_price: filters.min_price || undefined,
      max_price: filters.max_price || undefined,
    })
      .then(data => {
        if (cancelled) return
        setCourses(data.courses)
        setCategories(data.categories)
        setLevels(data.levels ?? [])
        setDeliveries(data.deliveries ?? [])
        setTotal(data.total)
        setPages(data.pages)
      })
      .catch(err => { if (!cancelled) setError(err.message) })
      .finally(() => { if (!cancelled) setLoading(false) })

    return () => { cancelled = true }
  }, [filters.category, filters.search, filters.page, filters.level, filters.delivery, filters.min_price, filters.max_price])

  return { courses, categories, levels, deliveries, total, pages, loading, error }
}
