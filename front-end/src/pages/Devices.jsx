import { useEffect, useState } from "react";
import { useParams } from "react-router";
import PageHeader from "../components/PageHeader";
import DataTable from "../components/DataTable";
import ErrorMessage, { getApiError } from "../components/ErrorMessage";
import { shopService } from "../services/shopService";

function Devices() {
  const { shopId } = useParams();
  const [data, setData] = useState([]);
  const [busy, setBusy] = useState(true);
  const [error, setError] = useState("");
  useEffect(() => {
    shopService.devices.list(shopId, { per_page: 100 })
      .then(({ data: response }) => setData(response.data.devices || []))
      .catch((requestError) => setError(getApiError(requestError)))
      .finally(() => setBusy(false));
  }, [shopId]);
  const columns = [
    { key: "id", label: "#" },
    { key: "device_type", label: "Device Type" },
    { key: "brand", label: "Brand" },
    { key: "model", label: "Model" },
    { key: "serial_number", label: "Serial" },
  ];

  return (
    <section className="content-card">
      <PageHeader title="Devices" />
      <ErrorMessage error={error} />
      {busy ? <div className="loading-state">Loading devices...</div> :
        data.length === 0 ? <div className="empty-state">No devices found.</div> :
          <DataTable columns={columns} data={data} />}
    </section>
  );
}

export default Devices;