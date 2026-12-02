import { assetUrl, getCamel, USE_MOCK } from './api'
import { FEED_MIX } from '@/constants/feed'
import { toDirectoryItem } from './directoryService'
import { brandPool, interleave, mockFeedPage } from '@/mocks/feedData'

export async function fetchFeed({ role, cursor = null, categoryId = null, mixed = false }) {
  if (USE_MOCK) return mockFeedPage({ role, cursor, categoryId, mixed })

  const page = Number(cursor) || 1
  const campaignParams = new URLSearchParams({
    page: String(page),
    per_page: String(mixed ? (FEED_MIX[role] ?? FEED_MIX.guest).brands : 15),
  })
  if (categoryId) campaignParams.set('brand_category_id', String(categoryId))
  const campaignPagePromise = getCamel(`/feed?${campaignParams}`)
  const creatorPagePromise = mixed
    ? getCamel(`/creators?page=${page}&per_page=${(FEED_MIX[role] ?? FEED_MIX.guest).creators}`)
    : Promise.resolve(null)
  const [campaignPage, creatorPage] = await Promise.all([campaignPagePromise, creatorPagePromise])
  const campaignItems = campaignPage.data.map(toFeedItem)
  const creatorItems = creatorPage?.data.map((creator) => toDirectoryItem(creator, 'creator')) ?? []

  return {
    items: mixed ? interleave(creatorItems, campaignItems) : campaignItems,
    nextCursor: role === 'guest' || !hasMore(campaignPage, creatorPage) ? null : String(page + 1),
  }
}

function hasMore(campaignPage, creatorPage) {
  return campaignPage.currentPage < campaignPage.lastPage ||
    (creatorPage && creatorPage.currentPage < creatorPage.lastPage)
}

export async function fetchFeedCategories() {
  if (USE_MOCK) {
    return [...new Set(brandPool.map((brand) => brand.category))]
      .map((name) => ({ id: name, name }))
  }
  return getCamel('/brandCategories')
}

function toFeedItem(raw) {
  const brand = raw.brand ?? {}
  const id = raw.publicId ?? raw.id
  return {
    type: 'brand',
    id,
    slug: brand.publicId,
    brandId: brand.publicId,
    name: brand.user?.name ?? 'Brand',
    image: assetUrl(brand.user?.userImage),
    tone: Number(raw.id) % 6,
    category: brand.brandCategories?.[0]?.name ?? 'Brand',
    tagline: raw.title,
    about: brand.bio ?? '',
    task: { id, title: raw.title, description: raw.description ?? '', budget: raw.budget },
    lookingFor: [],
  }
}
