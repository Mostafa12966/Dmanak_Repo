import { useEffect, useState } from "react";
import { useNavigate, useParams } from "react-router";
import ErrorMessage, { getApiError } from "../components/ErrorMessage";
import { repairService } from "../services/repairService";
import { useAuth } from "../context/AuthContext";

export default function TechnicianDashboard() {
  const { shopId } = useParams();
  const auth = useAuth();
  const navigate = useNavigate();
  const [orders, setOrders] = useState([]);
  const [busy, setBusy] = useState(true);
  const [error, setError] = useState("");

  const load = async () => {
    setBusy(true); setError("");
    try {
      const { data } = await repairService.list(shopId, { per_page: 100 });
      setOrders(data.data.repair_orders || []);
    } catch (requestError) {
      setError(getApiError(requestError));
    } finally {
      setBusy(false);
    }
  };

  useEffect(() => { load(); }, [shopId]);

  const updateStatus = async (orderId, status) => {
    setError("");
    try {
      await repairService.updateStatus(shopId, orderId, { status });
      await load();
    } catch (requestError) {
      setError(getApiError(requestError));
    }
  };

  return (
    <main className="workspace-page">
      <header className="workspace-header">
        <div><p className="eyebrow">Technician</p><h1>Assigned repairs</h1></div>
        <button className="secondary" onClick={async () => { await auth.logout(); navigate("/login"); }}>Logout</button>
      </header>
      <ErrorMessage error={error} />
      {busy ? <div className="loading-state">Loading assigned repairs...</div> :
        orders.length === 0 ? <div className="empty-state">No repair requests are assigned to you.</div> :
          <section className="content-card">
            <div className="table-wrapper">
              <table className="data-table">
                <thead><tr><th>Code</th><th>Customer</th><th>Device</th><th>Status</th><th>Update</th></tr></thead>
                <tbody>{orders.map((order) => (
                  <tr key={order.id}>
                    <td>{order.tracking_code}</td>
                    <td>{order.submitter_name}</td>
                    <td>{order.device?.brand} {order.device?.model}</td>
                    <td>{order.current_status?.replaceAll("_", " ")}</td>
                    <td>
                      <select aria-label={`Status for ${order.tracking_code}`} defaultValue={order.current_status} onChange={(event) => updateStatus(order.id, event.target.value)}>
                        {["received","inspecting","waiting_for_parts","repairing","repaired","ready_for_pickup","delivered"].map((status) => <option key={status} value={status}>{status.replaceAll("_", " ")}</option>)}
                      </select>
                    </td>
                  </tr>
                ))}</tbody>
              </table>
            </div>
          </section>}
    </main>
  );
}
