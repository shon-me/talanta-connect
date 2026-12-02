import { assetUrl, getCamel, USE_MOCK } from './api'
import { creators } from '@/mocks/homeData'

const LIMIT = 4

export async function fetchFeaturedCreators() {
  // BACKEND: GET /api/featuredCreators and GET /api/creators/
  if (USE_MOCK) return creators.slice(0, LIMIT)

  const [featuredResponse, creatorsResponse] = await Promise.all([
    getCamel('/featuredCreators'),
    getCamel('/creators?per_page=100'),
  ])
  const featured = Array.isArray(featuredResponse) ? featuredResponse : featuredResponse.data
  const availableCreators = creatorsResponse.data ?? []

  return featured
    .filter((item) => item.isActive)
    .sort((a, b) => a.sortOrder - b.sortOrder)
    .flatMap((item) => {
      const creator = availableCreators.find((candidate) => candidate.id === item.creatorId)
      return creator ? [{
        id: item.id,
        slug: creator.publicId,
        name: creator.user?.name ?? 'Creator',
        craft: creator.creatorCategories?.[0]?.name ?? 'Creator',
        bio: item.description ?? creator.bio ?? '',
        skills: creator.creatorCategories?.map((category) => category.name) ?? [],
        image: assetUrl(item.imagePath ?? creator.user?.userImage),
      }] : []
    })
    .slice(0, LIMIT)
}
