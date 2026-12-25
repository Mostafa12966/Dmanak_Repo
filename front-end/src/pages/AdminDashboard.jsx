import {
  ClipboardList,
  Wrench,
  ShieldCheck,
  Users
} from "lucide-react";

import { Link } from "react-router";

import StatCard from "../components/StatCard";
import DataTable from "../components/DataTable";
import StatusBadge from "../components/StatusBadge";
import { useEffect, useState } from "react";
import ErrorMessage, { getApiError } from "../components/ErrorMessage";
import { adminService } from "../services/adminService";
function AdminDashboard() {
  const [shops, setShops] = useState([]);
  const [pending, setPending] = useState([]);
  const [busy, setBusy] = useState(true);
  const [error, setError] = useState("");
  useEffect(() => {
    Promise.all([adminService.shops({ per_page: 100 }), adminService.pending({ per_page: 100 })])
      .then(([allResponse, pendingResponse]) => {
        setShops(allResponse.data.data.shops || []);
        setPending(pendingResponse.data.data.shops || []);
      })
      .catch((requestError) => setError(getApiError(requestError)))
      .finally(() => setBusy(false));
  }, []);
  const columns = [
    { key: "id", label: "Ticket" },
    { key: "name", label: "Shop" },
    { key: "phone", label: "Phone" },
    {
      key: "status",
      label: "Status",
      render: (value) => <StatusBadge status={value} />
    }
  ];

  return (
    <div>
      <div className="stats-grid">
        <StatCard
          title="Total Requests"
          value={busy ? "..." : String(shops.length)}
          icon={ClipboardList}
        />

        <StatCard
          title="In Progress"
          value={busy ? "..." : String(pending.length)}
          icon={Wrench}
          color="orange"
        />

        <StatCard
          title="Ready for Pickup"
          value={busy ? "..." : String(shops.filter((shop) => shop.status === "approved").length)}
          icon={ShieldCheck}
          color="green"
        />

        <StatCard
          title="Customers"
          value={busy ? "..." : String(shops.filter((shop) => shop.status === "suspended").length)}
          icon={Users}
        />
      </div>

      <section className="content-card">
        <div className="page-header">
          <h2>Recent Shops</h2>

          <Link to="/admin">
            View All
          </Link>
        </div>
        <ErrorMessage error={error} />
        {busy ? <div className="loading-state">Loading dashboard...</div> :
          shops.length === 0 ? <div className="empty-state">No shops found.</div> :
            <DataTable columns={columns} data={shops} />}
      </section>
    </div>
  );
}

export default AdminDashboard;