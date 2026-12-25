import { useEffect, useState } from "react";

import { Link, useParams } from "react-router";

import PageHeader from "../components/PageHeader";
import DataTable from "../components/DataTable";
import StatusBadge from "../components/StatusBadge";

import ErrorMessage, { getApiError } from "../components/ErrorMessage";
import { repairService } from "../services/repairService";

function RepairRequests() {
  const { shopId } = useParams();
  const [search, setSearch] = useState("");
  const [data, setData] = useState([]);
  const [busy, setBusy] = useState(true);
  const [error, setError] = useState("");
  useEffect(() => {
    repairService.list(shopId, { per_page: 100 })
      .then(({ data: response }) => setData(response.data.repair_orders || []))
      .catch((requestError) => setError(getApiError(requestError)))
      .finally(() => setBusy(false));
  }, [shopId]);

  const filteredRequests = data.filter((request) => {
    const keyword = search.toLowerCase();
    return (
      (request.submitter_name || "").toLowerCase().includes(keyword) ||
      `${request.device?.brand || ""} ${request.device?.model || ""}`.toLowerCase().includes(keyword)
    );
  });

  const columns = [
    { key: "id", label: "#" },
    { key: "submitter_name", label: "Customer" },
    { key: "device", label: "Device", render: (value) => `${value?.brand || ""} ${value?.model || ""}`.trim() || "-" },
    {
      key: "current_status",
      label: "Status",
      render: (value) => <StatusBadge status={value} />
    },
    { key: "created_at", label: "Date", render: (value) => value ? new Date(value).toLocaleDateString() : "-" }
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
      <ErrorMessage error={error} />
      {busy ? <div className="loading-state">Loading repair requests...</div> :
        filteredRequests.length === 0 ? <div className="empty-state">No repair requests found.</div> :
          <DataTable columns={columns} data={filteredRequests} renderActions={(request) => (
            <Link to={`/shop/${shopId}/requests/${request.id}`}>View</Link>
          )} />}
    </section>
  );
}

export default RepairRequests;