import { useState } from "react";

import { Link } from "react-router";

import PageHeader from "../components/PageHeader";
import DataTable from "../components/DataTable";
import StatusBadge from "../components/StatusBadge";

import { repairRequests } from "../data/mockData";

function RepairRequests() {
  const [search, setSearch] = useState("");

  const filteredRequests = repairRequests.filter((request) => {
    const keyword = search.toLowerCase();

    return (
      request.customer.toLowerCase().includes(keyword) ||
      request.device.toLowerCase().includes(keyword)
    );
  });

  const columns = [
    { key: "id", label: "#" },
    { key: "customer", label: "Customer" },
    { key: "device", label: "Device" },
    {
      key: "status",
      label: "Status",
      render: (value) => <StatusBadge status={value} />
    },
    { key: "date", label: "Date" }
  ];

  return (
    <section className="content-card">
      <PageHeader title="Repair Requests" />

      <input
        className="search-input"
        type="search"
        placeholder="Search by customer or device..."
        value={search}
        onChange={(event) => setSearch(event.target.value)}
      />

      <DataTable
        columns={columns}
        data={filteredRequests}
        renderActions={(request) => (
          <Link to={`/admin/requests/${request.id}`}>
            View
          </Link>
        )}
      />
    </section>
  );
}

export default RepairRequests;