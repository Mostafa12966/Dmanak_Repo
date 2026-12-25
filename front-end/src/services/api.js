import axios from "axios";

const configuredBaseUrl = (import.meta.env.VITE_API_BASE_URL || "http://127.0.0.1:8000").replace(/\/$/, "");
const baseURL = configuredBaseUrl.endsWith("/api/v1")
  ? configuredBaseUrl
  : `${configuredBaseUrl}/api/v1`;

const api = axios.create({
  baseURL,
  timeout: 10000,
  headers: {
    Accept: "application/json",
    "Content-Type": "application/json"
  }
});

api.interceptors.request.use((config) => {
  const token = localStorage.getItem("dmanak_token");
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (import.meta.env.DEV) {
      console.error("[Dmanak API]", {
        method: error.config?.method?.toUpperCase(),
        url: error.config?.url,
        status: error.response?.status,
        code: error.code,
      });
    }
    if (error.response?.status === 401) {
      localStorage.removeItem("dmanak_token");
      localStorage.removeItem("dmanak_user");
      window.dispatchEvent(new CustomEvent("dmanak:unauthorized"));
    }
    return Promise.reject(error);
  }
);

export default api;