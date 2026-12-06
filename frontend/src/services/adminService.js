import { assetUrl, del, getCamel, sendCamel, upload } from '@/services/api'

export async function fetchUsers({ page = 1, search = '' } = {}) {
  const params = new URLSearchParams({ page: String(page), per_page: '20' })
  const response = await getCamel(`/users?${params}`)
  const needle = search.trim().toLowerCase()
  return {
    items: response.data
      .filter((user) => !needle || `${user.name} ${user.email} ${user.role?.name}`.toLowerCase().includes(needle))
      .map((user) => ({
        ...user,
        roleName: user.role?.name ?? 'Unknown',
        active: Boolean(user.isActive),
      })),
    currentPage: response.currentPage,
    lastPage: response.lastPage,
    total: response.total,
  }
}

export const deactivateUser = (id) => sendCamel('PATCH', `/users/${id}/deactivate`)
export const fetchRoles = () => getCamel('/roles')
export const createRole = (role) => sendCamel('POST', '/roles', role)
export const updateRole = (id, role) => sendCamel('PATCH', `/roles/${id}`, role)

export async function fetchCategories() {
  const [brands, creators] = await Promise.all([
    getCamel('/brandCategories'),
    getCamel('/creatorCategories'),
  ])
  return { brands, creators }
}

export const createCategory = (type, category) =>
  sendCamel('POST', `/${type}Categories`, category)
export const updateCategory = (type, id, category) =>
  sendCamel('PATCH', `/${type}Categories/${id}`, category)

export async function fetchTransactions({ page = 1 } = {}) {
  const response = await getCamel(`/transactions?page=${page}&per_page=20`)
  return {
    items: response.data.map((transaction) => ({ ...transaction, routeId: transaction.publicId })),
    currentPage: response.currentPage,
    lastPage: response.lastPage,
    total: response.total,
  }
}

export const updateTransactionStatus = (id, status) =>
  sendCamel('PATCH', `/transactions/${id}/status`, { status })
export const updateCampaignStatus = (id, status) =>
  sendCamel('PATCH', `/campaings/${id}`, { status })

export async function fetchLandingContent() {
  const [hero, cta, featuredBrands, featuredCreators, brands, creators] = await Promise.all([
    getCamel('/heroSlides'),
    getCamel('/callToActions'),
    getCamel('/featuredBrands'),
    getCamel('/featuredCreators'),
    getCamel('/brands?per_page=100'),
    getCamel('/creators?per_page=100'),
  ])
  return {
    hero: hero.map((slide) => ({
      id: slide.id,
      videoPath: slide.videoPath,
      posterPath: slide.posterPath,
      videoUrl: assetUrl(slide.videoPath),
      posterUrl: assetUrl(slide.posterPath),
      title: slide.title,
      subtitle: slide.subtitle ?? '',
      sortOrder: slide.sortOrder,
      isActive: slide.isActive,
      videoFile: null,
      posterFile: null,
    })),
    cta: {
      id: cta.find((item) => item.isActive)?.id ?? cta[0]?.id,
      title: cta.find((item) => item.isActive)?.title ?? cta[0]?.title ?? '',
      lead: cta.find((item) => item.isActive)?.description ?? cta[0]?.description ?? '',
    },
    featuredBrandIds: featuredBrands.map((item) => item.brandId),
    featuredCreatorIds: featuredCreators.map((item) => item.creatorId),
    featuredBrandEntries: featuredBrands,
    featuredCreatorEntries: featuredCreators,
    brands: brands.data.map((item) => ({ id: item.id, name: item.user?.name ?? 'Brand' })),
    creators: creators.data.map((item) => ({ id: item.id, name: item.user?.name ?? 'Creator' })),
  }
}

export async function saveLandingContent(content) {
  for (const [index, slide] of content.hero.entries()) {
    await saveHeroSlide(slide, index)
  }
  await Promise.all((content.removedHeroIds ?? []).map((id) => del(`/heroSlides/${id}`)))

  if (content.cta.id) {
    await sendCamel('PATCH', `/callToActions/${content.cta.id}`, {
      title: content.cta.title,
      description: content.cta.lead,
      isActive: true,
    })
  } else {
    await sendCamel('POST', '/callToActions', {
      title: content.cta.title,
      description: content.cta.lead,
      isActive: true,
    })
  }

  async function saveHeroSlide(slide, sortOrder) {
    const videoFile = selectedFile(slide.videoFile)
    const posterFile = selectedFile(slide.posterFile)
    const payload = {
      title: slide.title,
      subtitle: slide.subtitle,
      sortOrder,
      isActive: slide.isActive,
    }

    if (slide.id && !videoFile && !posterFile) {
      return sendCamel('PATCH', `/heroSlides/${slide.id}`, payload)
    }

    const formData = new FormData()
    formData.append('title', slide.title)
    formData.append('subtitle', slide.subtitle)
    formData.append('sort_order', String(sortOrder))
    formData.append('is_active', slide.isActive ? '1' : '0')
    if (videoFile) formData.append('video_path', videoFile)
    if (posterFile) formData.append('poster_path', posterFile)

    if (slide.id) {
      formData.append('_method', 'PATCH')
      return upload('POST', `/heroSlides/${slide.id}`, formData)
    }

    return upload('POST', '/heroSlides', formData)
  }

  function selectedFile(value) {
    return Array.isArray(value) ? value[0] : value
  }

  await Promise.all([
    saveFeaturedItems('featuredBrands', 'brandId', content.featuredBrandIds, content.featuredBrandEntries),
    saveFeaturedItems('featuredCreators', 'creatorId', content.featuredCreatorIds, content.featuredCreatorEntries),
  ])
}

async function saveFeaturedItems(endpoint, idField, selectedIds, existingItems) {
  const selected = new Set(selectedIds)
  await Promise.all(existingItems.map((item) =>
    selected.has(item[idField])
      ? sendCamel('PATCH', `/${endpoint}/${item.id}`, { sortOrder: selectedIds.indexOf(item[idField]), isActive: true })
      : del(`/${endpoint}/${item.id}`),
  ))
  const existingIds = new Set(existingItems.map((item) => item[idField]))
  await Promise.all(selectedIds.filter((id) => !existingIds.has(id)).map((id) =>
    sendCamel('POST', `/${endpoint}`, {
      [idField]: id,
      sortOrder: selectedIds.indexOf(id),
      isActive: true,
    }),
  ))
}

export async function fetchSystemAnalysis({ transactionsPage = 1, campaignsPage = 1 } = {}) {
  const [users, transactions, campaigns] = await Promise.all([
    getCamel('/users?page=1'),
    getCamel(`/transactions?page=${transactionsPage}&per_page=20`),
    getCamel(`/campaings?page=${campaignsPage}&per_page=20`),
  ])
  return {
    kpis: [
      { key: 'users', label: 'Registered accounts', value: users.total, delta: 'All platform accounts', icon: 'mdi-account-multiple-outline' },
      { key: 'transactions', label: 'Transactions', value: transactions.total, delta: 'All platform transactions', icon: 'mdi-cash-multiple' },
      { key: 'campaigns', label: 'Campaigns', value: campaigns.total, delta: 'All campaigns', icon: 'mdi-bullhorn-outline' },
    ],
    recentTransactions: transactions.data,
    transactionsTotal: transactions.total,
    campaigns: campaigns.data.map((campaign) => ({
      id: campaign.publicId,
      title: campaign.title,
      brandName: campaign.brand?.user?.name ?? 'Brand',
      status: campaign.status,
      budget: campaign.budget,
    })),
    campaignsTotal: campaigns.total,
  }
}
