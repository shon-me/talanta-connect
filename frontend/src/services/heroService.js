import { assetUrl, getCamel, USE_MOCK } from './api'
import { heroSlides } from '@/mocks/homeData'

export async function fetchHeroSlides() {
  // BACKEND: GET /api/heroSlides -> { video_path, poster_path, sort_order, is_active, title, subtitle }
  if (USE_MOCK) return heroSlides

  const data = await getCamel('/heroSlides')
  return data
    .filter((slide) => slide.isActive)
    .sort((a, b) => a.sortOrder - b.sortOrder)
    .map((s) => ({
    id: s.id,
    video: assetUrl(s.videoPath),
    poster: assetUrl(s.posterPath),
    title: s.title,
    subtitle: s.subtitle,
    }))
}
