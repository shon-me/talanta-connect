import { getCamel, sendCamel, USE_MOCK } from './api'
import * as mock from '@/mocks/dashboardData'

const items = (response) => response?.data ?? response ?? []

export const fetchCreatorCollaborations = async () => {
  if (USE_MOCK) return mock.creatorCollaborations()
  const response = await getCamel('/proposals?per_page=100')
  const proposals = items(response)
  return {
    invites: proposals
      .filter((proposal) => proposal.initiatedBy === 'brand' && proposal.status === 'pending')
      .map((proposal) => ({
        id: proposal.publicId,
        name: proposal.brand?.user?.name ?? 'Brand',
        category: '',
        task: proposal.campaign?.title ?? 'Direct proposal',
        amount: proposal.amount,
        currency: proposal.currency,
        message: proposal.description,
        slug: proposal.brand?.publicId,
      })),
    brands: proposals
      .filter((proposal) => proposal.status === 'accepted')
      .map((proposal) => ({
        id: proposal.publicId,
        name: proposal.brand?.user?.name ?? 'Brand',
        category: '',
        task: proposal.campaign?.title ?? 'Direct proposal',
        workStatus: proposal.workStatus ?? 'in_progress',
        paymentStatus: proposal.transactions?.find((transaction) => transaction.type === 'payment')?.status ?? null,
        amount: proposal.amount,
        currency: proposal.currency,
        since: proposal.updatedAt,
        slug: proposal.brand?.publicId,
      })),
  }
}

export const answerInvite = (id, decision) => {
  if (USE_MOCK) return mock.respondToInvite(id, decision)
  return sendCamel('POST', `/proposals/${id}/responses`, {
    action: decision === 'decline' ? 'reject' : decision,
    message: decision === 'accept' ? 'Proposal accepted.' : 'Proposal rejected.',
  })
}

export const completeProposalWork = (id) => {
  if (USE_MOCK) return mock.completeCreatorWork(id)
  return sendCamel('POST', `/proposals/${id}/complete`)
}

const unavailableScopes = () => Promise.reject(new Error('Scope management is not available in the backend yet.'))
export const fetchScopes = unavailableScopes
export const saveScope = unavailableScopes
export const deleteScope = unavailableScopes
export const submitScope = unavailableScopes
