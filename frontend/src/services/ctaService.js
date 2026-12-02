import { get, USE_MOCK } from "./api";

export async function fetchCTA() {
  if (USE_MOCK) return { title: 'Join Talanta Connect', description: 'Connect with brands and creators.' }

  const response = await get('/callToActions')
  const list = Array.isArray(response) ? response : (response?.data ?? []);
  const item = list.find((callToAction) => callToAction.is_active) ?? list[0]

  return item
    ? { title: item.title, description: item.description }
    : { title: 'Join Talanta Connect', description: 'Connect with brands and creators.' }
}
