// Where the admin area lives. Change it before going live: set VITE_ADMIN_PATH in .env to a long,
// random address (for example /ops-7f3k9q2xv8). Hiding the address is only a first layer. The real
// protection is the staff/admin role check on the server.
export const ADMIN_BASE = import.meta.env.VITE_ADMIN_PATH || '/tc-admin-x7k2p9'

export const DASHBOARD_BASE = {
  creator: '/dashboard/creator',
  brand: '/dashboard/brand',
  admin: ADMIN_BASE,
}

export const DASHBOARD_LABEL = { creator: 'Creator', brand: 'Brand', admin: 'Admin' }

// path is relative to the dashboard's base address ('' is the first page)
export const dashboardNav = {
  creator: [
    { label: 'Profile', icon: 'mdi-account-outline', path: 'profile' },
    { label: 'Campaigns', icon: 'mdi-bullhorn-outline', path: 'campaigns' },
    { label: 'Brands', icon: 'mdi-storefront-outline', path: 'brands' },
    { label: 'Proposals', icon: 'mdi-handshake-outline', path: 'collaborations' },
    { label: 'Payments', icon: 'mdi-wallet-outline', path: 'payments' },
  ],
  brand: [
    { label: 'Profile', icon: 'mdi-account-outline', path: 'profile' },
    { label: 'Campaigns', icon: 'mdi-bullhorn-outline', path: 'campaigns' },
    { label: 'Creators', icon: 'mdi-account-group-outline', path: 'creators' },
    { label: 'Proposals', icon: 'mdi-handshake-outline', path: 'collaborations' },
    { label: 'Payments', icon: 'mdi-wallet-outline', path: 'payments' },
  ],
  admin: [
    { label: 'Analysis', icon: 'mdi-chart-box-outline', path: '' },
    { label: 'User accounts', icon: 'mdi-account-multiple-outline', path: 'users' },
    { label: 'Transactions', icon: 'mdi-cash-multiple', path: 'transactions' },
    { label: 'Roles', icon: 'mdi-shield-account-outline', path: 'roles', roles: ['administrator', 'staff'] },
    { label: 'Categories', icon: 'mdi-shape-outline', path: 'categories', roles: ['administrator'] },
    { label: 'Landing content', icon: 'mdi-page-layout-header', path: 'content', roles: ['administrator'] },
    { label: 'Legal documents', icon: 'mdi-file-document-outline', path: 'documents', roles: ['administrator', 'staff'] },
  ],
}

// Icons for the kinds of activity and notification
export const TYPE_ICONS = {
  payment: 'mdi-cash-multiple',
  collaboration: 'mdi-handshake-outline',
  task: 'mdi-clipboard-text-outline',
  reminder: 'mdi-alarm',
  system: 'mdi-information-outline',
}
