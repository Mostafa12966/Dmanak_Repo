import { createContext, useContext, useEffect, useMemo, useState } from "react";
import { authService } from "../services/authService";

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [token, setToken] = useState(() => localStorage.getItem("dmanak_token"));
  const [user, setUser] = useState(null);
  const [memberships, setMemberships] = useState([]);
  const [applications, setApplications] = useState([]);
  const [loading, setLoading] = useState(Boolean(token));

  useEffect(() => {
    const handleUnauthorized = () => {
      setToken(null);
      setUser(null);
      setMemberships([]);
      setApplications([]);
      setLoading(false);
    };
    window.addEventListener("dmanak:unauthorized", handleUnauthorized);
    return () => window.removeEventListener("dmanak:unauthorized", handleUnauthorized);
  }, []);

  useEffect(() => {
    if (!token) {
      setLoading(false);
      return;
    }

    authService.me()
      .then(({ data }) => {
        setUser(data.data.user);
        setMemberships(data.data.memberships || []);
        setApplications(data.data.applications || []);
      })
      .catch(() => {
        setToken(null);
        setUser(null);
        setMemberships([]);
        setApplications([]);
        localStorage.removeItem("dmanak_token");
      })
      .finally(() => setLoading(false));
  }, [token]);

  const login = async (credentials) => {
    const { data } = await authService.login(credentials);
    const nextToken = data.data.token;
    localStorage.setItem("dmanak_token", nextToken);
    setLoading(true);
    setToken(nextToken);

    try {
      const me = await authService.me();
      setUser(me.data.data.user);
      setMemberships(me.data.data.memberships || []);
      setApplications(me.data.data.applications || []);
      return me.data.data;
    } catch (error) {
      localStorage.removeItem("dmanak_token");
      setToken(null);
      setUser(null);
      setMemberships([]);
      setApplications([]);
      throw error;
    } finally {
      setLoading(false);
    }
  };

  const register = async (payload) => {
    const { data } = await authService.register(payload);
    const nextToken = data.data.token;
    localStorage.setItem("dmanak_token", nextToken);
    setLoading(true);
    setToken(nextToken);
    try {
      const me = await authService.me();
      setUser(me.data.data.user);
      setMemberships(me.data.data.memberships || []);
      setApplications(me.data.data.applications || []);
      return me.data.data;
    } catch (error) {
      localStorage.removeItem("dmanak_token");
      setToken(null);
      setUser(null);
      setMemberships([]);
      setApplications([]);
      throw error;
    } finally {
      setLoading(false);
    }
  };

  const activateTechnician = async (token, payload) => {
    const { data } = await authService.activateTechnician(token, payload);
    const nextToken = data.data.token;
    localStorage.setItem("dmanak_token", nextToken);
    setLoading(true);
    setToken(nextToken);
    try {
      const me = await authService.me();
      setUser(me.data.data.user);
      setMemberships(me.data.data.memberships || []);
      setApplications(me.data.data.applications || []);
      return me.data.data;
    } finally {
      setLoading(false);
    }
  };

  const acceptTechnicianInvitation = async (token) => {
    const { data } = await authService.acceptTechnicianInvitation(token);
    const nextToken = data.data.token;
    localStorage.setItem("dmanak_token", nextToken);
    setLoading(true);
    setToken(nextToken);
    try {
      const me = await authService.me();
      setUser(me.data.data.user);
      setMemberships(me.data.data.memberships || []);
      setApplications(me.data.data.applications || []);
      return me.data.data;
    } finally {
      setLoading(false);
    }
  };

  const logout = async () => {
    try {
      await authService.logout();
    } finally {
      localStorage.removeItem("dmanak_token");
      setToken(null);
      setUser(null);
      setMemberships([]);
      setApplications([]);
    }
  };

  const value = useMemo(() => ({
    token,
    user,
    memberships,
    applications,
    loading,
    isAuthenticated: Boolean(token),
    isSuperAdmin: Boolean(user?.is_super_admin),
    login,
    register,
    activateTechnician,
    acceptTechnicianInvitation,
    logout,
  }), [token, user, memberships, applications, loading]);

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth() {
  return useContext(AuthContext);
}
