import api from "./api";

export const authService = {
  login: (credentials) => api.post("/login", {
    ...credentials,
    device_name: "Dmanak Web",
  }),
  register: (payload) => api.post("/register", {
    ...payload,
    device_name: "Dmanak Web",
  }),
  me: () => api.get("/me"),
  logout: () => api.post("/logout"),
  logoutAll: () => api.post("/logout-all"),
  updateProfile: (payload) => api.patch("/profile", payload),
  changePassword: (payload) => api.put("/profile/password", payload),
  activateTechnician: (token, payload) => api.post(`/technician-invitations/${encodeURIComponent(token)}/activate`, payload),
  acceptTechnicianInvitation: (token) => api.post(`/technician-invitations/${encodeURIComponent(token)}/accept`, {}),
};
