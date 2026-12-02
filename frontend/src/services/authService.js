import { get, post, USE_MOCK } from "./api";

const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

// Every auth response is turned into the one user shape the app uses
const toUser = (raw) => {
  const user = raw?.user ?? raw?.data ?? raw
  const rawRole = user?.role
  const role = String(typeof rawRole === 'object' ? rawRole?.name ?? '' : rawRole ?? '').toLowerCase()
  const fullName = user?.name ?? user?.full_name ?? ''
  const profileCategories = role === 'brand'
    ? raw?.profile?.brand_categories ?? raw?.profile?.brandCategories ?? []
    : role === 'creator'
      ? raw?.profile?.creator_categories ?? raw?.profile?.creatorCategories ?? []
      : []
  return {
    id: user?.id,
    name: fullName,
    fullName,
    email: user?.email ?? '',
    role,
    profileId: raw?.profile?.public_id ?? raw?.profile?.publicId,
    profileBio: raw?.profile?.bio ?? '',
    profileComplete: Boolean(
      user?.name &&
      user?.email &&
      user?.phone_number &&
      user?.address &&
      raw?.profile?.bio &&
      profileCategories.length,
    ),
  }
}

export async function registerUser({
  name,
  email,
  password,
  password_confirmation,
  role_id,
}) {
  // BACKEND: POST /api/register-user -> verification link sent to the supplied email.
  if (USE_MOCK) {
    await wait(800);
    return { id: 0, name, fullName: name, email, role: role_id === 2 ? 'brand' : 'creator' };
  }

  const data = await post("/register-user", {
    name,
    email,
    password,
    password_confirmation,
    role_id,
  });
  if (data?.token) {
    localStorage.setItem("token", data.token);
  }
  return toUser(data.user)
}

export async function resendVerificationEmail(email) {
  if (USE_MOCK) {
    await wait(500);
    return { message: "A new verification email has been sent." };
  }

  return post("/email/resend", { email });
}

export async function loginUser({ email, password }) {
  // BACKEND: POST /api/login-user -> { user, token }.
  if (USE_MOCK) {
    await wait(700);
    // Mock only: an email containing "brand" logs in as a brand manager, anything else as a creator
    return toUser({
      name: "Preview user",
      email,
      role: /brand/i.test(email) ? "BRAND" : "CREATOR",
    })
  }

  const data = await post("/login-user", { email, password });
  if (data?.token) localStorage.setItem("token", data.token)
  return toUser(await get('/me'))
}

export async function loginAdmin({ email, password }) {
  // The backend has no separate admin login or second-factor endpoint.
  if (USE_MOCK) {
    await wait(700);
    if (!/admin|staff/i.test(email))
      throw new Error("Incorrect details.");
    return { id: 0, fullName: "Preview admin", email, role: "administrator", profileComplete: true };
  }

  const data = await post("/login-user", { email, password })
  if (data?.token) localStorage.setItem("token", data.token)
  const user = toUser(await get('/me'))
  if (!['administrator', 'staff'].includes(user.role)) {
    localStorage.removeItem('token')
    throw new Error('This account does not have staff access.')
  }
  return user
}

export async function fetchCurrentUser() {
  // BACKEND: GET /api/me -> { user: { name, email, role } }.
  return toUser(await get("/me"))
}
