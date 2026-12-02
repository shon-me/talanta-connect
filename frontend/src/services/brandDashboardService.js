import { getCamel, sendCamel, USE_MOCK } from './api'
import * as mock from '@/mocks/dashboardData'

const items = (response) => response?.data ?? response ?? []

export const fetchCampaigns = async () => {
  if (USE_MOCK) return mock.campaigns()
  const response = await getCamel('/campaings?per_page=100')
  return items(response).map(toCampaign)
}

export const saveCampaign = async (campaign) => {
  if (USE_MOCK) return mock.saveCampaign(campaign)
  const payload = {
    title: campaign.title,
    description: campaign.description,
    budget: campaign.budget === '' ? null : Number(campaign.budget),
    status: campaign.status,
  }
  const saved = campaign.id
    ? sendCamel('PATCH', `/campaings/${campaign.id}`, payload)
    : sendCamel('POST', '/campaings', payload)
  return toCampaign(await saved)
}

export const deleteCampaign = (id) => {
  if (USE_MOCK) return mock.removeCampaign(id)
  return sendCamel('DELETE', `/campaings/${id}`)
}

export const changeCampaignStatus = (id, status) => {
  if (USE_MOCK) return mock.setCampaignStatus(id, status)
  return sendCamel('PATCH', `/campaings/${id}`, { status })
}

export const fetchBrandCollaborations = async () => {
  if (USE_MOCK) return mock.brandCollaborations()
  const response = await getCamel('/proposals?per_page=100')
  const proposals = items(response)
  return {
    requests: proposals
      .filter((proposal) => proposal.initiatedBy === 'creator' && proposal.status === 'pending')
      .map((proposal) => ({
        id: proposal.publicId,
        name: proposal.creator?.user?.name ?? 'Creator',
        craft: '',
        task: proposal.campaign?.title ?? 'Direct proposal',
        message: proposal.description,
        appliedAt: proposal.createdAt,
        slug: proposal.creator?.publicId,
        amount: proposal.amount,
        currency: proposal.currency,
        dueDate: proposal.dueDate,
      })),
    creators: proposals
      .filter((proposal) => proposal.status === 'accepted')
      .map((proposal) => ({
        id: proposal.publicId,
        name: proposal.creator?.user?.name ?? 'Creator',
        craft: '',
        task: proposal.campaign?.title ?? 'Direct proposal',
        workStatus: proposal.workStatus ?? 'in_progress',
        paymentStatus: proposal.transactions?.find((transaction) => transaction.type === 'payment')?.status ?? null,
        amount: proposal.amount,
        currency: proposal.currency,
        since: proposal.updatedAt,
        slug: proposal.creator?.publicId,
      })),
  }
}

export const answerRequest = (id, decision) => {
  if (USE_MOCK) return mock.respondToRequest(id, decision)
  return sendCamel('POST', `/proposals/${id}/responses`, {
    action: decision === 'decline' ? 'reject' : decision,
    message: decision === 'accept' ? 'Proposal accepted.' : 'Proposal rejected.',
  })
}

export const approveProposalCompletion = (id) => {
  if (USE_MOCK) return mock.approveBrandWork(id)
  return sendCamel('POST', `/proposals/${id}/approve-completion`)
}

function toCampaign(campaign) {
  return {
    id: campaign.publicId,
    title: campaign.title,
    description: campaign.description ?? '',
    status: campaign.status,
    budget: campaign.budget,
  }
}
