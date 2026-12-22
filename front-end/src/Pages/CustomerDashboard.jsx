import { Link } from "react-router";

import {
  ClipboardList,
  ShieldCheck,
  Wrench
} from "lucide-react";

import StatCard from
 "../components/StatCard";
import StatusBadge from "../components/StatusBadge";

import { repairRequests } from "../data/mockData";

function CustomerDashboard() {
  const request = repairRequests.find(
    (item) => item.id === 1002
  );

  return (
    <div>
      <div className="page-header">
        <h2>My Dashboard</h2>
      </div>

      <div className="stats-grid customer-stats">
        <StatCard
          title="Active Requests"
          value="1"
          icon={ClipboardList}
        />

        <StatCard
          title="Warranties"
          value="1"
          icon={ShieldCheck}
        />

        <StatCard
          title="Total Repairs"
          value="3"
          icon={Wrench}
        />
      </div>

      <section className="content-card">
        <h3>Recent Request</h3>

        <div className="request-summary">
          <div>
            <h4>Request #{request.id}</h4>

            <p>{request.device}</p>

            <p>{request.date}</p>

            <StatusBadge status={request.status} />
          </div>

          <Link
            className="primary-button"
            to={`/customer/track/${request.id}`}
          >
            View Details
          </Link>
        </div>
      </section>
    </div>
  );
}

export default CustomerDashboard;