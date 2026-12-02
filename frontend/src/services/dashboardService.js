import { getCamel, sendCamel, USE_MOCK } from './api'
import * as mock from '@/mocks/dashboardData'

const collection = (response) => response?.data ?? response ?? []
const unavailable = (feature) => () => Promise.reject(new Error(`${feature} is not available in the backend yet.`))

export const fetchPayments = async (role) => {
  if (USE_MOCK) return mock.payments(role)

  const methodsPath = role === 'brand' ? '/paymentMethods' : '/withdrawMethods'
  const [transactionsResponse, methodsResponse, walletsResponse] = await Promise.all([
    getCamel('/transactions?per_page=100'),
    getCamel(`${methodsPath}?per_page=100`),
    role === 'creator' ? getCamel('/wallets?per_page=100') : Promise.resolve({ data: [] }),
  ])
  const transactions = collection(transactionsResponse).map((transaction) => {
    const incoming = role === 'creator' && transaction.type === 'payment'
    const amount = Number(transaction.amount) * (incoming ? 1 : -1)
    return {
      id: transaction.publicId,
      date: transaction.createdAt,
      reference: transaction.publicId,
      description: transaction.type === 'payment' ? 'Proposal payment' : 'Wallet withdrawal',
      counterparty: transaction.type === 'payment' ? (role === 'brand' ? 'Creator' : 'Brand') : 'Withdrawal method',
      amount,
      currency: transaction.currency,
      status: transaction.status,
      type: transaction.type,
      method: transaction.type === 'payment' ? 'Payment' : 'Withdrawal',
    }
  })
  const methods = collection(methodsResponse).map(toMethod)
  const pending = transactions
    .filter((transaction) => ['pending', 'staged'].includes(transaction.status))
    .map((transaction) => ({
      id: transaction.id,
      description: transaction.description,
      counterparty: transaction.counterparty,
      amount: Math.abs(transaction.amount),
      status: transaction.status,
      type: transaction.type,
      since: transaction.date,
      dueDate: null,
    }))
  const history = transactions.filter((transaction) => !['pending', 'staged'].includes(transaction.status))
  const completed = transactions.filter((transaction) => transaction.status === 'completed')
  const pendingWithdrawals = transactions.filter((transaction) =>
    transaction.type === 'withdraw' && ['pending', 'staged'].includes(transaction.status),
  )
  const wallets = collection(walletsResponse)

  const summary = role === 'creator'
    ? [{
        key: 'available',
        label: 'Available balance',
        value: wallets.map((wallet) => `${wallet.currency} ${wallet.availableBalance}`).join(', ') || '0',
        hint: 'Across your wallets',
      }, {
        key: 'earned',
        label: 'Completed payments',
        value: completed.filter((transaction) => transaction.amount > 0).length,
        hint: 'Completed transactions',
      }, {
        key: 'pending',
        label: 'Staged and pending withdrawals',
        value: pendingWithdrawals.length,
        hint: 'Staged or submitted for processing',
      }]
    : [{
        key: 'spent',
        label: 'Completed payments',
        value: completed.reduce((total, transaction) => total + Math.abs(transaction.amount), 0),
        hint: 'Total paid',
      }, {
        key: 'pending',
        label: 'Pending payments',
        value: pending.length,
        hint: 'Still processing',
      }, {
        key: 'methods',
        label: 'Payment methods',
        value: methods.length,
        hint: 'Saved methods',
      }]

  return {
    summary,
    transactions: history,
    pending,
    methods,
    wallets: wallets.map((wallet) => ({
      id: wallet.id,
      currency: wallet.currency,
      availableBalance: Number(wallet.availableBalance ?? wallet.balance ?? 0),
    })),
  }
}

export const stageWithdrawal = async (input) => {
  if (USE_MOCK) return mock.stageWithdrawal(input)
  return sendCamel('POST', '/transactions/staged-withdrawals', {
    walletId: input.walletId,
    withdrawMethodId: input.withdrawMethodId,
    amount: Number(input.amount),
  })
}

export const submitStagedWithdrawal = (id) => {
  if (USE_MOCK) return mock.submitStagedWithdrawal(id)
  return sendCamel('POST', `/transactions/${id}/withdraw-now`)
}

export const addPaymentMethod = async (role, input) => {
  if (USE_MOCK) return mock.addMethod(role, input)
  const path = role === 'brand' ? '/paymentMethods' : '/withdrawMethods'
  return toMethod(await sendCamel('POST', path, input))
}

export const removePaymentMethod = (role, id) => {
  if (USE_MOCK) return mock.removeMethod(role, id)
  const path = role === 'brand' ? '/paymentMethods' : '/withdrawMethods'
  return sendCamel('DELETE', `${path}/${id}`)
}

export const makeDefaultMethod = (role, id) => {
  if (USE_MOCK) return mock.setDefaultMethod(role, id)
  const path = role === 'brand' ? '/paymentMethods' : '/withdrawMethods'
  return sendCamel('PATCH', `${path}/${id}`, { isDefault: true })
}

function maskDetail(value) {
  const digits = String(value).replace(/\D/g, '')
  return digits ? `**** ${digits.slice(-4)}` : ''
}

function toMethod(method) {
  const detail = method.details?.phone ?? method.details?.accountNumber ?? ''
  return {
    id: method.id,
    type: method.type,
    label: method.type,
    detail: maskDetail(detail),
    isDefault: method.isDefault,
    addedAt: method.createdAt,
  }
}

export const fetchOverview = unavailable('Dashboard overview')
export const fetchAnalytics = unavailable('Dashboard analytics')
export const fetchNotifications = unavailable('Notifications')
export const markNotificationRead = unavailable('Notifications')
export const markAllNotificationsRead = unavailable('Notifications')
export const addReminder = unavailable('Reminders')
export const dismissReminder = unavailable('Reminders')
export const fetchSettings = unavailable('Dashboard settings')
export const saveSettings = unavailable('Dashboard settings')
export const requestPasswordChange = unavailable('Password change requests')
