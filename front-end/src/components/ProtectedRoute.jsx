import { Navigate, useLocation, useParams } from "react-router";
import { useAuth } from "../context/AuthContext";

export default function ProtectedRoute({ children, superAdmin = false, shopRole = null, shopId = null }) {
  const auth = useAuth();
  const location = useLocation();
  const params = useParams();
  const routeShopId = shopId || params.shopId;

  if (auth.loading) {
    return <div className="loading-state">Loading...</div>;
  }
  if (!auth.isAuthenticated) {
    return <Navigate to="/login" replace state={{ from: location.pathname }} />;
  }
  if (superAdmin && !auth.isSuperAdmin) {
    return <Navigate to="/unauthorized" replace />;
  }
  if (routeShopId) {
    const membership = auth.memberships.find((item) => String(item.shop_id) === String(routeShopId));
    if (!membership || !membership.is_active) {
      return <Navigate to="/unauthorized" replace />;
    }
    if (membership.shop?.status && membership.shop.status !== "approved") {
      return <Navigate to="/unauthorized" replace />;
    }
    if (shopRole && membership.role !== shopRole) {
      return <Navigate to="/unauthorized" replace />;
    }
  }
  return children;
}
