import api from "./api";

export const repairService = {
  history: (params = {}) => api.get("/repairs/history", { params }),
  track: (trackingCode) => api.get(`/tracking/${encodeURIComponent(trackingCode)}`),
  list: (shopId, params = {}) => api.get(`/shops/${shopId}/repair-orders`, { params }),
  get: (shopId, repairOrderId) => api.get(`/shops/${shopId}/repair-orders/${repairOrderId}`),
  create: (shopId, data) => api.post(`/shops/${shopId}/repair-orders`, data),
  update: (shopId, repairOrderId, data) => api.patch(`/shops/${shopId}/repair-orders/${repairOrderId}`, data),
  updateStatus: (shopId, repairOrderId, data) => api.post(`/shops/${shopId}/repair-orders/${repairOrderId}/status`, data),
};