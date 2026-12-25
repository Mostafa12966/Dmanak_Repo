import { useEffect, useState } from "react";
import { useParams } from "react-router";
import DataTable from "../components/DataTable";
import PageHeader from "../components/PageHeader";
import StatusBadge from "../components/StatusBadge";
import ErrorMessage, { getApiError } from "../components/ErrorMessage";
import { repairService } from "../services/repairService";

function Warranties() {
  const { shopId } = useParams();
  const [warranties, setWarranties] = useState([]);
  const [busy, setBusy] = useState(true);
  const [error, setError] = useState("");
  useEffect(() => {
    repairService.list(shopId, { per_page: 100 })
      .then(({ data: response }) => setWarranties((response.data.repair_orders || []).filter((order) => order.warranty).map((order) => ({
        id: order.warranty.id,
        device: `${order.device?.brand || ""} ${order.device?.model || ""}`.trim(),
        until: order.warranty.end_date,
        status: order.warranty.status,
      }))))
      .catch((requestError) => setError(getApiError(requestError)))
      .finally(() => setBusy(false));
  }, [shopId]);
  const columns = [
    { key: "id", label: "#" },
    { key: "device", label: "Device" },
    { key: "until", label: "Warranty Until" },
    {
      key: "status",
      label: "Status",
      render: (value) => <StatusBadge status={value} />
    }
  ];

  return (
    <section className="content-card">
      <PageHeader title="Warranties" />
      <ErrorMessage error={error} />
      {busy ? <div className="loading-state">Loading warranties...</div> :
        warranties.length === 0 ? <div className="empty-state">No warranties found.</div> :
          <DataTable columns={columns} data={warranties} />}
    </section>
  );
}

export default Warranties;