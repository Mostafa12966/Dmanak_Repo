import { Outlet } from "react-router";

import Sidebar from "../components/Sidebar";
import Navbar from "../components/Navbar";

function CustomerLayout() {
  return (
    <div className="app-layout">
      <Sidebar role="customer" />

      <div className="main-area">
        <Navbar title="Customer Portal" user="Sara Ali" />

        <main className="page-content">
          <Outlet />
        </main>
      </div>
    </div>
  );
}

export default CustomerLayout;