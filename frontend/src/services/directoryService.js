import { assetUrl, getCamel, USE_MOCK } from './api'
import { brandPool, creatorPool } from '@/mocks/feedData'

export async function fetchDirectory(kind, { role, cursor = null, search = '', categoryIds = [] }) {
  // BACKEND: GET /api/brands/?page=&per_page=&search= and GET /api/creators/?page=&per_page=&search=
  const page = Number(cursor) || 1
  if (USE_MOCK) {
    const source = kind === 'brand' ? brandPool : creatorPool
    const needle = search.trim().toLowerCase()
    const filtered = source.filter((item) =>
      (!categoryIds.length || categoryIds.some((id) =>
        item.category === id || item.craft === id || item.skills?.includes(id),
      )) &&
      (!needle || [item.name, item.slug, item.category, item.craft, item.bio, ...(item.skills ?? [])]
        .some((value) => String(value ?? '').toLowerCase().includes(needle))),
    )
    const start = (page - 1) * 15
    return {
      items: filtered.slice(start, start + 15),
      nextCursor: start + 15 < filtered.length ? String(page + 1) : null,
    }
  }

  const params = new URLSearchParams({ page: String(page), per_page: '15' })
  if (search.trim()) params.set('search', search.trim())
  categoryIds.forEach((id) => params.append('category_ids[]', String(id)))
  const data = await getCamel(`/${kind}s?${params}`)
  return {
    items: data.data.map((raw) => toDirectoryItem(raw, kind)),
    nextCursor: data.currentPage < data.lastPage ? String(data.currentPage + 1) : null,
  }
}

export async function fetchDirectoryCategories(kind) {
  if (USE_MOCK) {
    const source = kind === 'brand' ? brandPool : creatorPool
    const names = source.flatMap((item) =>
      kind === 'brand' ? [item.category] : item.skills ?? [],
    )
    return [...new Set(names)].map((name) => ({ id: name, name }))
  }
  return getCamel(`/${kind}Categories`)
}

export function toDirectoryItem(raw, kind) {
  const isBrand = kind === 'brand'
  const categories = isBrand ? raw.brandCategories : raw.creatorCategories
  return {
    type: kind,
    id: raw.publicId,
    slug: raw.publicId,
    name: raw.user?.name ?? kind,
    image: assetUrl(raw.user?.userImage),
    tone: Number(raw.id) % 6,
    category: categories?.[0]?.name ?? (isBrand ? 'Brand' : 'Creator'),
    craft: categories?.map((category) => category.name).join(', ') ?? '',
    location: '',
    tagline: categories?.[0]?.name ?? '',
    about: raw.bio ?? '',
    bio: raw.bio ?? '',
    skills: categories?.map((category) => category.name) ?? [],
    startingRate: '',
    availability: '',
  }
}
