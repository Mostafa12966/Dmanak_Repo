import api from "./api";

export const repairService = {
  getAll: async () => {
    const response = await api.get("/repairs");

    return response.data;
  },

  getById: async (id) => {
    const response = await api.get(`/repairs/${id}`);

    return response.data;
  },

  create: async (data) => {
    const response = await api.post("/repairs", data);

    return response.data;
  },

  update: async (id, data) => {
    const response = await api.patch(`/repairs/${id}`, data);

    return response.data;
  },

  remove: async (id) => {
    const response = await api.delete(`/repairs/${id}`);

    return response.data;
  }
};