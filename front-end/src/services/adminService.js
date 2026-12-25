import api from "./api";

export const adminService = {
  dashboard: () => api.get("/admin/dashboard"),
  shops: (params = {}) => api.get("/admin/shops", { params }),
  pending: (params = {}) => api.get("/admin/shops/pending", { params }),
  get: (shopId) => api.get(`/admin/shops/${shopId}`),
  approve: (shopId) => api.post(`/admin/shops/${shopId}/approve`),
  reject: (shopId, reason) => api.post(`/admin/shops/${shopId}/reject`, { reason }),
  suspend: (shopId) => api.post(`/admin/shops/${shopId}/suspend`),
  reactivate: (shopId) => api.post(`/admin/shops/${shopId}/reactivate`),
};
