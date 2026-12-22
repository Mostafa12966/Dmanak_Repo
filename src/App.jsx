import { Routes, Route, Navigate } from "react-router";

import Login from "./pages/Login";
import Register from "./pages/Register";

import AdminLayout from "./layouts/AdminLayout";
import CustomerLayout from "./layouts/CustomerLayout";

import AdminDashboard from "./pages/AdminDashboard";
import RepairRequests from "./pages/RepairRequests";
import RequestDetails from "./pages/RequestDetails";

import Customers from "./pages/Customers";
import Devices from "./pages/Devices";
import Technicians from "./pages/Technicians";
import Warranties from "./pages/Warranties";

import CustomerDashboard from "./pages/CustomerDashboard";
import TrackRequest from "./pages/TrackRequest";
import ReceiptWarranty from "./pages/ReceiptWarranty";

function App() {
  return (
    <Routes>
      <Route
        path="/"
        element={<Navigate to="/login" replace />}
      />

      <Route path="/login" element={<Login />} />

      <Route path="/register" element={<Register />} />

      <Route element={<AdminLayout />}>
        <Route
          path="/admin"
          element={<AdminDashboard />}
        />

        <Route
          path="/admin/requests"
          element={<RepairRequests />}
        />

        <Route
          path="/admin/requests/:id"
          element={<RequestDetails />}
        />

        <Route
          path="/admin/customers"
          element={<Customers />}
        />

        <Route
          path="/admin/devices"
          element={<Devices />}
        />

        <Route
          path="/admin/technicians"
          element={<Technicians />}
        />

        <Route
          path="/admin/warranties"
          element={<Warranties />}
        />
      </Route>

      <Route element={<CustomerLayout />}>
        <Route
          path="/customer"
          element={<CustomerDashboard />}
        />

        <Route
          path="/customer/track/:id"
          element={<TrackRequest />}
        />

        <Route
          path="/customer/receipt/:id"
          element={<ReceiptWarranty />}
        />
      </Route>

      <Route
        path="*"
        element={<Navigate to="/login" replace />}
      />
    </Routes>
  );
}

export default App;