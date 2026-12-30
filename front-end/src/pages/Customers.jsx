import { useEffect, useState } from "react";
import { useParams } from "react-router";
import PageHeader from "../components/PageHeader";
import DataTable from "../components/DataTable";
import ErrorMessage, { getApiError } from "../components/ErrorMessage";
import { repairService } from "../services/repairService";

function Customers() {
  const { shopId } = useParams();
  const [customers, setCustomers] = useState([]);
  const [search, setSearch] = useState("");
  const [busy, setBusy] = useState(true);
  const [error, setError] = useState("");
  useEffect(() => {
    repairService.list(shopId, { per_page: 100 })
      .then(({ data: response }) => {
        const unique = new Map();
        (response.data.repair_orders || []).forEach((order) => {
          const key = order.customer_id || `${order.submitter_email || ""}:${order.submitter_phone || ""}:${order.submitter_name || ""}`;
          if (!unique.has(key)) {
            unique.set(key, { id: order.customer_id || key, name: order.submitter_name, phone: order.submitter_phone, email: order.submitter_email || "-" });
          }
        });
        setCustomers([...unique.values()]);
      })
      .catch((requestError) => setError(getApiError(requestError)))
      .finally(() => setBusy(false));
  }, [shopId]);
  const columns = [
    { key: "id", label: "#" },
    { key: "name", label: "Name" },
    { key: "phone", label: "Phone" },
    { key: "email", label: "Email" }
  ];

  const keyword = search.trim().toLowerCase();
  const filteredCustomers = keyword
    ? customers.filter((customer) => (
      (customer.name || "").toLowerCase().includes(keyword) ||
      (customer.phone || "").toLowerCase().includes(keyword) ||
      (customer.email || "").toLowerCase().includes(keyword)
    ))
    : customers;

  return (
    <section className="content-card">
      <PageHeader title="Customers" />

      <input
        className="search-input"
        type="search"
        placeholder="Search by name, phone or email..."
        value={search}
        onChange={(event) => setSearch(event.target.value)}
      />
      <ErrorMessage error={error} />
      {busy ? <div className="loading-state">Loading customers...</div> :
        customers.length === 0 ? <div className="empty-state">No customers found in repair orders.</div> :
          filteredCustomers.length === 0 ? <div className="empty-state">No customers match "{search.trim()}".</div> :
            <DataTable columns={columns} data={filteredCustomers} />}
    </section>
  );
}

export default Customers;