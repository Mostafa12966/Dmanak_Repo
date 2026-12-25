import api from "./api";

export const customerService = {
  notifications: {
    list: (params = {}) => api.get("/notifications", { params }),
    read: (notificationId) => api.post(`/notifications/${notificationId}/read`),
    readAll: () => api.post("/notifications/read-all"),
  },
  reviews: {
    list: (params = {}) => api.get("/reviews", { params }),
    create: (repairOrderId, payload) => api.post(`/repair-orders/${repairOrderId}/reviews`, payload),
  },
};
