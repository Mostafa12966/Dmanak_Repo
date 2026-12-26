import api from "./api";

export const shopService = {
  registerApplication: (payload) => api.post("/shops/register", payload),
  applicationStatus: (shopId) => api.get(`/shop-applications/${shopId}/status`),
  register: (payload) => api.post("/shops", payload),
  get: (shopId) => api.get(`/shops/${shopId}`),
  update: (shopId, payload) => api.patch(`/shops/${shopId}`, payload),
  devices: {
    list: (shopId, params = {}) => api.get(`/shops/${shopId}/devices`, { params }),
    create: (shopId, payload) => api.post(`/shops/${shopId}/devices`, payload),
    update: (shopId, deviceId, payload) => api.patch(`/shops/${shopId}/devices/${deviceId}`, payload),
    remove: (shopId, deviceId) => api.delete(`/shops/${shopId}/devices/${deviceId}`),
  },
  memberships: {
    list: (shopId, params = {}) => api.get(`/shops/${shopId}/memberships`, { params }),
    create: (shopId, payload) => api.post(`/shops/${shopId}/memberships`, payload),
    update: (shopId, membershipId, payload) => api.patch(`/shops/${shopId}/memberships/${membershipId}`, payload),
  },
  warranties: {
    create: (shopId, repairOrderId, payload) => api.post(`/shops/${shopId}/repair-orders/${repairOrderId}/warranties`, payload),
    update: (shopId, repairOrderId, payload) => api.patch(`/shops/${shopId}/repair-orders/${repairOrderId}/warranty`, payload),
    lookup: (payload) => api.post("/warranties/lookup", payload),
    claim: (payload) => api.post("/warranties/claim", payload),
  },
  technicianInvitations: {
    create: (shopId, payload) => api.post(`/shops/${shopId}/technicians/invitations`, payload),
    list: (shopId) => api.get(`/shops/${shopId}/technicians/invitations`),
  },
};
