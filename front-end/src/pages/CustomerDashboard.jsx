import { Link } from "react-router";

import {
  ClipboardList,
  ShieldCheck,
  Wrench
} from "lucide-react";

import StatCard from
 "../components/StatCard";
import StatusBadge from "../components/StatusBadge";
import { useEffect, useState } from "react";
import ErrorMessage, { getApiError } from "../components/ErrorMessage";
import { repairService } from "../services/repairService";

function CustomerDashboard() {
  const [orders, setOrders] = useState([]);
  const [busy, setBusy] = useState(true);
  const [error, setError] = useState("");
  useEffect(() => {
    repairService.history({ per_page: 100 })
      .then(({ data: response }) => setOrders(response.data.repair_orders || []))
      .catch((requestError) => setError(getApiError(requestError)))
      .finally(() => setBusy(false));
  }, []);
  const request = orders[0];

  return (
    <div>
      <div className="page-header">
        <h2>My Dashboard</h2>
      </div>

      <div className="stats-grid customer-stats">
        <StatCard
          title="Active Requests"
          value={busy ? "..." : String(orders.filter((item) => item.current_status !== "delivered").length)}
          icon={ClipboardList}
        />

        <StatCard
          title="Warranties"
          value={busy ? "..." : String(orders.filter((item) => item.warranty).length)}
          icon={ShieldCheck}
        />

        <StatCard
          title="Total Repairs"
          value={busy ? "..." : String(orders.length)}
          icon={Wrench}
        />
      </div>

      <ErrorMessage error={error} />
      {busy ? <div className="loading-state">Loading dashboard...</div> :
      !request ? <section className="content-card"><div className="empty-state">No repair requests found.</div></section> :
      <section className="content-card">
        <h3>Recent Request</h3>

        <div className="request-summary">
          <div>
            <h4>Request #{request.tracking_code}</h4>

            <p>{request.device?.brand} {request.device?.model}</p>

            <p>{request.received_at ? new Date(request.received_at).toLocaleDateString() : "-"}</p>

            <StatusBadge status={request.current_status} />
            {request.warranty && (
              <div className="warranty-summary">
                <strong>Warranty</strong>
                <span>{request.warranty.warranty_code}</span>
                <span>Expires {request.warranty.end_date}</span>
              </div>
            )}
          </div>

          <Link
            className="primary-button"
            to={`/customer/track/${request.tracking_code}`}
          >
            View Details
          </Link>
        </div>
      </section>}
    </div>
  );
}

export default CustomerDashboard;