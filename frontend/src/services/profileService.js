import { assetUrl, getCamel, sendCamel, upload, USE_MOCK } from './api'
import { mockBrandProfile, mockCreatorProfile } from '@/mocks/profileData'

export async function fetchBrandProfile(slug) {
  // BACKEND: GET /api/brands/{brand} and GET /api/feed/
  if (USE_MOCK) return mockBrandProfile(slug)

  const [detail, directory, feed] = await Promise.all([
    getCamel(`/brands/${encodeURIComponent(slug)}`),
    getCamel('/brands?per_page=100'),
    getCamel('/feed?per_page=100'),
  ])
  const d = directory.data.find((brand) => brand.publicId === detail.publicId) ?? detail
  const tasks = feed.data
    .filter((campaign) => campaign.brand?.publicId === detail.publicId)
    .map((campaign) => ({
      id: campaign.publicId,
      title: campaign.title,
      description: campaign.description ?? '',
      budget: campaign.budget,
      tone: Number(campaign.id) % 6,
    }))

  return {
    type: 'brand',
    id: detail.publicId,
    slug: detail.publicId,
    name: d.user?.name ?? 'Brand',
    category: d.brandCategories?.[0]?.name ?? 'Brand',
    tagline: d.brandCategories?.[0]?.name ?? '',
    about: d.bio ?? '',
    location: '',
    image: assetUrl(d.user?.userImage),
    tone: Number(d.id) % 6,
    following: false,
    pay: null,
    lookingFor: d.brandCategories?.map((category) => category.name) ?? [],
    tasks,
  }
}

export async function fetchCreatorProfile(slug) {
  // BACKEND: GET /api/creators/{creator}
  if (USE_MOCK) return mockCreatorProfile(slug)

  const [detail, directory] = await Promise.all([
    getCamel(`/creators/${encodeURIComponent(slug)}`),
    getCamel('/creators?per_page=100'),
  ])
  const d = directory.data.find((creator) => creator.publicId === detail.publicId) ?? detail
  const categories = d.creatorCategories ?? []
  return {
    type: 'creator',
    id: detail.publicId,
    slug: detail.publicId,
    name: d.user?.name ?? 'Creator',
    craft: categories.map((category) => category.name).join(', '),
    location: '',
    bio: d.bio,
    skills: categories.map((category) => category.name),
    startingRate: '',
    availability: '',
    image: assetUrl(d.user?.userImage),
    tone: Number(d.id) % 6,
    following: false,
    portfolio: [],
  }
}

export const setFollowing = () => Promise.reject(new Error('Following profiles is not available in the backend yet.'))

export async function fetchOwnProfile() {
  const response = await getCamel('/me')
  const user = response.user
  const profile = response.profile ?? {}
  const role = String(user.role?.name ?? user.role ?? '').toLowerCase()
  const categories = await getCamel(role === 'brand' ? '/brandCategories' : '/creatorCategories')
  const selectedCategories = role === 'brand' ? profile.brandCategories ?? [] : profile.creatorCategories ?? []
  return {
    id: user.id,
    name: user.name ?? '',
    email: user.email ?? '',
    phoneNumber: user.phoneNumber ?? '',
    address: user.address ?? '',
    image: assetUrl(user.userImage),
    role,
    profileId: profile.publicId,
    bio: profile.bio ?? '',
    categories,
    categoryIds: selectedCategories.map((category) => category.id),
    profileComplete: Boolean(user.name && user.email && user.phoneNumber && user.address && profile.bio && selectedCategories.length),
  }
}

export async function saveOwnProfile(profile, imageFile) {
  const userData = new FormData()
  userData.append('name', profile.name)
  userData.append('email', profile.email)
  userData.append('phone_number', profile.phoneNumber)
  userData.append('address', profile.address)
  userData.append('_method', 'PATCH')
  if (imageFile) userData.append('user_image', imageFile)

  await upload('POST', `/users/${profile.id}`, userData)
  const route = profile.role === 'brand' ? 'brands' : 'creators'
  await sendCamel('PATCH', `/${route}/${profile.profileId}`, {
    bio: profile.bio,
    categoryIds: profile.categoryIds,
  })
  return fetchOwnProfile()
}

export async function submitProposal({ brandId, creatorId, campaignId, description, amount, currency, dueDate }) {
  if (USE_MOCK) throw new Error('Proposals require a connection to the backend.')
  return sendCamel('POST', '/proposals', {
    ...(brandId ? { brandId } : {}),
    ...(creatorId ? { creatorId } : {}),
    ...(campaignId ? { campaingId: campaignId } : {}),
    description,
    amount: Number(amount),
    currency,
    dueDate,
  })
}
