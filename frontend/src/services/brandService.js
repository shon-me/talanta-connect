import { assetUrl, getCamel, USE_MOCK } from './api'
import { brands } from '@/mocks/homeData'

export async function fetchFeaturedBrands() {
  // BACKEND: GET /api/featuredBrands and GET /api/brands/
  if (USE_MOCK) return brands

  const [featuredResponse, brandsResponse] = await Promise.all([
    getCamel('/featuredBrands'),
    getCamel('/brands?per_page=100'),
  ])
  const featured = Array.isArray(featuredResponse) ? featuredResponse : featuredResponse.data
  const availableBrands = brandsResponse.data ?? []

  return featured
    .filter((item) => item.isActive)
    .sort((a, b) => a.sortOrder - b.sortOrder)
    .flatMap((item) => {
      const brand = availableBrands.find((candidate) => candidate.id === item.brandId)
      return brand ? [{
        id: item.id,
        slug: brand.publicId,
        name: brand.user?.name ?? 'Brand',
        tagline: brand.brandCategories?.[0]?.name ?? '',
        description: item.description ?? brand.bio ?? '',
        image: assetUrl(item.imagePath ?? brand.user?.userImage),
      }] : []
    })
}
