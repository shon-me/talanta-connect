import { createRouter, createWebHistory } from "vue-router";
import { ADMIN_BASE } from "@/constants/dashboardNav";
import { USE_MOCK } from "@/services/api";
import { useAuthStore } from "@/stores/auth";
import { resolveAccess } from "./access";

const sharedPages = (kind) => [
  {
    path: "profile",
    name: `${kind}-profile`,
    component: () => import("@/views/dashboard/SettingsPage.vue"),
    meta: { title: "Profile", allowIncompleteProfile: true },
  },
  {
    path: "payments",
    name: `${kind}-payments`,
    component: () => import("@/views/dashboard/PaymentsPage.vue"),
    meta: { title: "Payments" },
  },
];

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),

  scrollBehavior(to, from, savedPosition) {
    if (savedPosition) return { ...savedPosition, behavior: "instant" };
    if (to.hash) return { el: to.hash, behavior: "smooth" };
    return { top: 0, behavior: "instant" };
  },

  routes: [
    {
      path: "/",
      name: "landing",
      component: () => import("@/views/LandingView.vue"),
      meta: { guestOnly: true, snap: true },
    },

    {
      path: "/home",
      name: "home",
      component: () => import("@/views/HomeView.vue"),
      meta: { requiresAuth: true },
    },
    {
      path: "/campaigns",
      name: "campaigns",
      component: () => import("@/views/HomeView.vue"),
      meta: { completeProfile: true },
    },

    {
      path: "/signup",
      name: "signup",
      component: () => import("@/views/SignupView.vue"),
      meta: { guestOnly: true },
    },

    {
      path: "/email-verified",
      name: "email-verified",
      component: () => import("@/views/EmailVerifiedView.vue"),
    },

    {
      path: "/about",
      name: "about",
      component: () => import("@/views/LegalDocumentView.vue"),
      props: { slug: "about" },
    },
    {
      path: "/contact",
      name: "contact",
      component: () => import("@/views/LegalDocumentView.vue"),
      props: { slug: "contact" },
    },
    {
      path: "/privacy",
      name: "privacy",
      component: () => import("@/views/LegalDocumentView.vue"),
      props: { slug: "privacy-policy" },
    },
    {
      path: "/terms",
      name: "terms",
      component: () => import("@/views/LegalDocumentView.vue"),
      props: { slug: "terms-of-service" },
    },
    {
      path: "/personal-data",
      name: "personal-data",
      component: () => import("@/views/LegalDocumentView.vue"),
      props: { slug: "personal-data" },
    },
    {
      path: "/cookies",
      name: "cookies",
      component: () => import("@/views/LegalDocumentView.vue"),
      props: { slug: "cookie-policy" },
    },

    {
      path: "/login",
      name: "login",
      component: () => import("@/views/LoginView.vue"),
      meta: { guestOnly: true },
    },

    {
      path: "/brand/:slug",
      name: "brand",
      component: () => import("@/views/BrandView.vue"),
      meta: { requiresAuth: true },
    },

    {
      path: "/brands",
      name: "brands",
      component: () => import("@/views/BrandsView.vue"),
    },

    {
      path: "/creator/:slug",
      name: "creator",
      component: () => import("@/views/CreatorView.vue"),
      meta: { requiresAuth: true },
    },

    {
      path: "/creators",
      name: "creators",
      component: () => import("@/views/CreatorsView.vue"),
    },

    // ---------- creator dashboard ----------
    {
      path: "/dashboard/creator",
      component: () => import("@/views/dashboard/DashboardLayout.vue"),
      props: { kind: "creator" },
      meta: { requiresAuth: true, role: "creator", dashboard: true },
      children: [
        {
          path: "",
          redirect: { name: "creator-campaigns" },
        },
        {
          path: "campaigns",
          name: "creator-campaigns",
          component: () => import("@/views/HomeView.vue"),
          meta: { title: "Campaigns" },
        },
        {
          path: "brands",
          name: "creator-brands",
          component: () => import("@/views/BrandsView.vue"),
          meta: { title: "Brands" },
        },
        {
          path: "collaborations",
          name: "creator-collaborations",
          component: () => import("@/views/dashboard/creator/BrandsPage.vue"),
          meta: { title: "Brand collaborations" },
        },
        ...sharedPages("creator"),
      ],
    },

    // ---------- brand dashboard ----------
    {
      path: "/dashboard/brand",
      component: () => import("@/views/dashboard/DashboardLayout.vue"),
      props: { kind: "brand" },
      meta: { requiresAuth: true, role: "brand", dashboard: true },
      children: [
        {
          path: "",
          redirect: { name: "brand-campaigns" },
        },
        {
          path: "campaigns",
          name: "brand-campaigns",
          component: () => import("@/views/dashboard/brand/CampaignsPage.vue"),
          meta: { title: "Campaigns" },
        },
        {
          path: "collaborations",
          name: "brand-collaborations",
          component: () => import("@/views/dashboard/brand/CreatorsPage.vue"),
          meta: { title: "Creator collaborations" },
        },
        {
          path: "creators",
          name: "brand-creators",
          component: () => import("@/views/CreatorsView.vue"),
          meta: { title: "Creators" },
        },
        ...sharedPages("brand"),
      ],
    },

    {
      path: `${ADMIN_BASE}/login`,
      name: "admin-login",
      component: () => import("@/views/admin/AdminLoginView.vue"),
      meta: { admin: true, adminLogin: true },
    },
    {
      path: ADMIN_BASE,
      component: () => import("@/views/dashboard/DashboardLayout.vue"),
      props: { kind: "admin" },
      meta: { admin: true, dashboard: true },
      children: [
        {
          path: "",
          name: "admin-analysis",
          component: () => import("@/views/admin/AnalysisPage.vue"),
          meta: { title: "Analysis", roles: ["staff", "administrator"] },
        },
        {
          path: "users",
          name: "admin-users",
          component: () => import("@/views/admin/VerificationPage.vue"),
          meta: { title: "User accounts", roles: ["staff", "administrator"] },
        },
        {
          path: "transactions",
          name: "admin-transactions",
          component: () => import("@/views/admin/LogsPage.vue"),
          meta: { title: "Transactions", roles: ["staff", "administrator"] },
        },
        {
          path: "roles",
          name: "admin-roles",
          component: () => import("@/views/admin/SecurityPage.vue"),
          meta: { title: "Roles", roles: ["staff", "administrator"] },
        },
        {
          path: "categories",
          name: "admin-categories",
          component: () => import("@/views/admin/CategoriesPage.vue"),
          meta: { title: "Categories", roles: ["administrator"] },
        },
        {
          path: "content",
          name: "admin-content",
          component: () => import("@/views/admin/LandingEditorPage.vue"),
          meta: { title: "Landing content", roles: ["administrator"] },
        },
        {
          path: "documents",
          name: "admin-documents",
          component: () => import("@/views/admin/LegalDocumentsPage.vue"),
          meta: { title: "Legal documents", roles: ["staff", "administrator"] },
        },
      ],
    },

    // Anything else
    {
      path: "/:pathMatch(.*)*",
      name: "notfound",
      component: () => import("@/views/NotFoundView.vue"),
    },
  ],
});

router.beforeEach(async (to) => {
  const auth = useAuthStore();

  // DEV ONLY (mock mode): ?as=brand | creator | admin | guest on any address
  if (import.meta.env.DEV && USE_MOCK && to.query.as)
    auth.devPreview(String(to.query.as));

  await auth.restore();
  return resolveAccess(to, auth);
});

export default router;
