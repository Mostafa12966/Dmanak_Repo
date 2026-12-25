import { Routes, Route, Navigate, Link } from "react-router";
import Login from "./pages/Login";
import Register from "./pages/Register";
import Landing from "./pages/Landing";
import PublicTracking from "./pages/PublicTracking";
import SuperAdmin from "./pages/SuperAdmin";
import ShopWorkspace from "./pages/ShopWorkspace";
import CustomerPortal from "./pages/CustomerPortal";
import ProtectedRoute from "./components/ProtectedRoute";
import CustomerDashboard from "./pages/CustomerDashboard";
import Customers from "./pages/Customers";
import Devices from "./pages/Devices";
import RepairRequests from "./pages/RepairRequests";
import RequestDetails from "./pages/RequestDetails";
import Technicians from "./pages/Technicians";
import Warranties from "./pages/Warranties";
import TrackRequest from "./pages/TrackRequest";
import ReceiptWarranty from "./pages/ReceiptWarranty";
import RegisterShop from "./pages/RegisterShop";
import ShopApplicationStatus from "./pages/ShopApplicationStatus";
import ActivateTechnician from "./pages/ActivateTechnician";
import TechnicianDashboard from "./pages/TechnicianDashboard";

function App() {
  return (
    <Routes>
      <Route path="/" element={<Landing />} />
      <Route path="/login" element={<Login />} />
      <Route path="/register" element={<Register />} />
      <Route path="/register-shop" element={<RegisterShop />} />
      <Route path="/shop-application/:shopId" element={<ShopApplicationStatus />} />
      <Route path="/activate-technician/:token" element={<ActivateTechnician />} />
      <Route path="/track/:code" element={<PublicTracking />} />
      <Route path="/admin" element={<ProtectedRoute superAdmin><SuperAdmin /></ProtectedRoute>} />
      <Route path="/shop/:shopId/*" element={<ProtectedRoute shopRole="shop_admin"><ShopWorkspace /></ProtectedRoute>} />
      <Route path="/shop/:shopId/technician" element={<ProtectedRoute shopRole="technician"><TechnicianDashboard /></ProtectedRoute>} />
      <Route path="/customer" element={<ProtectedRoute><CustomerPortal /></ProtectedRoute>} />
      <Route path="/customer/dashboard" element={<ProtectedRoute><CustomerDashboard /></ProtectedRoute>} />
      <Route path="/customer/track/:id" element={<ProtectedRoute><TrackRequest /></ProtectedRoute>} />
      <Route path="/customer/receipt/:id" element={<ProtectedRoute><ReceiptWarranty /></ProtectedRoute>} />
      <Route path="/shop/:shopId/dashboard" element={<ProtectedRoute><ShopWorkspace /></ProtectedRoute>} />
      <Route path="/shop/:shopId/devices" element={<ProtectedRoute shopRole="shop_admin"><Devices /></ProtectedRoute>} />
      <Route path="/shop/:shopId/customers" element={<ProtectedRoute shopRole="shop_admin"><Customers /></ProtectedRoute>} />
      <Route path="/shop/:shopId/requests" element={<ProtectedRoute shopRole="shop_admin"><RepairRequests /></ProtectedRoute>} />
      <Route path="/shop/:shopId/requests/:id" element={<ProtectedRoute shopRole="shop_admin"><RequestDetails /></ProtectedRoute>} />
      <Route path="/shop/:shopId/technicians" element={<ProtectedRoute shopRole="shop_admin"><Technicians /></ProtectedRoute>} />
      <Route path="/shop/:shopId/warranties" element={<ProtectedRoute shopRole="shop_admin"><Warranties /></ProtectedRoute>} />
      <Route path="/unauthorized" element={<main className="public-tracking"><section className="content-card"><h1>Unauthorized</h1><p>You do not have permission to access this area.</p><Link className="primary-button" to="/">Return home</Link></section></main>} />
      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  );
}

export default App;