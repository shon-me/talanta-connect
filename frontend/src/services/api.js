import axios from "axios";
import { camelizeKeys, snakeKeys } from "@/utils/case";

const BASE_URL = import.meta.env.VITE_API_URL || "";
const API_ORIGIN = new URL(BASE_URL || window.location.origin, window.location.origin).origin;
const ASSET_BASE_URL = import.meta.env.VITE_ASSET_URL || "";
export const USE_MOCK = !BASE_URL;

export const assetUrl = (path) => {
  if (!path) return ''
  if (/^(https?:)?\/\//.test(path)) return path
  const assetPath = path.replace(/^\/+/, '').replace(/^storage\//, '')
  return ASSET_BASE_URL
    ? new URL(assetPath, `${ASSET_BASE_URL.replace(/\/+$/, '')}/`).toString()
    : new URL(`/storage/${assetPath}`, API_ORIGIN).toString()
}

const headers = {
  Accept: "application/json",
  "Content-Type": "application/json",
};

const http = axios.create({
  baseURL: BASE_URL,
  timeout: 100000,
  withCredentials: false, // send the session cookie
  withXSRFToken: false, // send the XSRF-TOKEN cookie as a header
  headers,
});

http.interceptors.request.use((config) => {
  const token = localStorage.getItem("token");
  if (token) config.headers.Authorization = `Bearer ${token}`;
  else delete config.headers.Authorization;
  return config;
});

// One place that turns every failure into a plain Error with .status and .fields
http.interceptors.response.use(
  (res) => res.data,
  async (err) => {
    const data = err.response?.data;
    const error = new Error(
      err.code === "ECONNABORTED"
        ? "The server took too long to answer. Try again."
        : !err.response
          ? "Could not reach the server. Check your connection."
          : (data?.detail ??
            data?.message ??
            Object.values(data ?? {}).flat()[0] ??
            "Something went wrong. Try again."),
    );
    error.status = err.response?.status;
    error.fields = data;

    if (error.status === 401) {
      // session ended: sign out locally
      localStorage.removeItem("token");
      const { useAuthStore } = await import("@/stores/auth");
      useAuthStore().setUser(null);
    }
    return Promise.reject(error);
  },
);

export const request = (path, { method = "GET", body, signal, headers: requestHeaders } = {}) =>
  http.request({ url: path, method, data: body, signal, headers: requestHeaders });
export const get = (path, o) => request(path, o);
export const getBlob = (path) => http.get(path, { responseType: "blob" });
export const post = (path, body, o) =>
  request(path, { ...o, method: "POST", body });
export const put = (path, body, o) =>
  request(path, { ...o, method: "PUT", body });
export const patch = (path, body, o) =>
  request(path, { ...o, method: "PATCH", body });
export const del = (path, o) => request(path, { ...o, method: "DELETE" });

export const getCamel = async (path, o) => camelizeKeys(await get(path, o));
export const sendCamel = async (method, path, body) =>
  camelizeKeys(
    await request(path, { method, body: body ? snakeKeys(body) : undefined }),
  );
export const upload = async (method, path, body) =>
  camelizeKeys(await request(path, {
    method,
    body,
    headers: { "Content-Type": "multipart/form-data" },
  }));
