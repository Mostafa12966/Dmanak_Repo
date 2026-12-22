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

import { repairRequests } from "../data/mockData";
function AdminDashboard() {
  const columns = [
    { key: "id", label: "Ticket" },
    { key: "customer", label: "Customer" },
    { key: "device", label: "Device" },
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
          value="124"
          icon={ClipboardList}
        />

        <StatCard
          title="In Progress"
          value="48"
          icon={Wrench}
          color="orange"
        />

        <StatCard
          title="Ready for Pickup"
          value="32"
          icon={ShieldCheck}
          color="green"
        />

        <StatCard
          title="Customers"
          value="892"
          icon={Users}
        />
      </div>

      <section className="content-card">
        <div className="page-header">
          <h2>Recent Requests</h2>

          <Link to="/admin/requests">
            View All
          </Link>
        </div>

        <DataTable
          columns={columns}
          data={repairRequests}
        />
      </section>
    </div>
  );
}

export default AdminDashboard;