import { Outlet } from "react-router";

import Sidebar from "../components/Sidebar";
import Navbar from "../components/Navbar";

function AdminLayout() {
  return (
    <div className="app-layout">
      <Sidebar role="admin" />

      <div className="main-area">
        <Navbar title="Admin Dashboard" user="Admin" />

        <main className="page-content">
          <Outlet />
        </main>
      </div>
    </div>
  );
}

export default AdminLayout;