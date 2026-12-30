import { useEffect, useState } from "react";
import { useParams } from "react-router";
import PageHeader from "../components/PageHeader";
import DataTable from "../components/DataTable";
import ErrorMessage, { getApiError } from "../components/ErrorMessage";
import { shopService } from "../services/shopService";

const SEARCH_DEBOUNCE_MS = 350;

function Devices() {
  const { shopId } = useParams();
  const [data, setData] = useState([]);
  const [search, setSearch] = useState("");
  const [busy, setBusy] = useState(true);
  const [error, setError] = useState("");
  const keyword = search.trim();

  useEffect(() => {
    let cancelled = false;
    // The device list can be long, so the filter runs on the API (?search=,
    // which matches device type, brand, model and serial) instead of over a
    // partial page of results. Typing is debounced so a search costs one request.
    const delay = keyword ? SEARCH_DEBOUNCE_MS : 0;
    const timer = setTimeout(() => {
      const params = { per_page: 100 };
      if (keyword) {
        params.search = keyword;
      }
      setBusy(true);
      setError("");
      shopService.devices.list(shopId, params)
        .then(({ data: response }) => {
          if (!cancelled) {
            setData(response.data.devices || []);
          }
        })
        .catch((requestError) => {
          if (!cancelled) {
            setError(getApiError(requestError));
          }
        })
        .finally(() => {
          if (!cancelled) {
            setBusy(false);
          }
        });
    }, delay);

    return () => {
      cancelled = true;
      clearTimeout(timer);
    };
  }, [shopId, keyword]);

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

      <input
        className="search-input"
        type="search"
        placeholder="Search by type, brand, model or serial..."
        value={search}
        onChange={(event) => setSearch(event.target.value)}
      />
      <ErrorMessage error={error} />
      {busy ? <div className="loading-state">Loading devices...</div> :
        data.length === 0
          ? <div className="empty-state">{keyword ? `No devices match "${keyword}".` : "No devices found."}</div>
          : <DataTable columns={columns} data={data} />}
    </section>
  );
}

export default Devices;
