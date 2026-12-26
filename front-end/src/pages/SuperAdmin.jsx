import { useEffect, useState } from "react";
import { useNavigate } from "react-router";
import { adminService } from "../services/adminService";
import { useAuth } from "../context/AuthContext";
import ErrorMessage, { getApiError } from "../components/ErrorMessage";

export default function SuperAdmin() {
  const auth = useAuth();
  const navigate = useNavigate();
  const [shops, setShops] = useState([]);
  const [pending, setPending] = useState([]);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const [reason, setReason] = useState("");

  const load = async () => {
    setBusy(true);
    setError("");
    try {
      const [all, applications] = await Promise.all([
        adminService.shops({ per_page: 100 }),
        adminService.pending({ per_page: 100 }),
      ]);
      setShops(all.data.data.shops || []);
      setPending(applications.data.data.shops || []);
    } catch (requestError) {
      setError(getApiError(requestError));
    } finally {
      setBusy(false);
    }
  };

  useEffect(() => { load(); }, []);

  const act = async (action, shopId) => {
    setError("");
    try {
      if (action === "reject" && !reason.trim()) {
        setError("A rejection reason is required.");
        return;
      }
      await ({
        approve: () => adminService.apapprove(shopId),
        reject: () => adminService.reject(shopId, reason),
        suspend: () => adminService.suspend(shopId),
        reactivate: () => adminService.reactivate(shopId),
      }[action]());
      setReason("");
      await load();
    } catch (requestError) {
      setError(getApiError(requestError));
    }
  };

  return (
    <main className="workspace-page">
      <header className="workspace-header">
        <div><p className="eyebrow">Super Admin</p><h1>Platform administration</h1></div>
        <button className="secondary" onClick={async () => { await auth.logout(); navigate("/login"); }}>Logout</button>
      </header>
      <ErrorMessage error={error} />
      {busy && <div className="loading-state">Loading shops...</div>}
      <section className="content-card">
        <h2>Pending applications</h2>
        {pending.length === 0 ? <div className="empty-state">No pending applications.</div> : (
          <div className="table-wrapper"><table className="data-table"><thead><tr><th>Shop</th><th>Phone</th><th>Address</th><th>Actions</th></tr></thead><tbody>
            {pending.map((shop) => (
              <tr key={shop.id}><td>{shop.name}</td><td>{shop.phone}</td><td>{shop.address}</td><td>
                <div className="row-actions">
                  <button className="success-button" onClick={() => act("approve", shop.id)}>Approve</button>
                  <input aria-label="Rejection reason" value={reason} onChange={(event) => setReason(event.target.value)} placeholder="Reject reason" />
                  <button className="danger-button" onClick={() => act("reject", shop.id)}>Reject</button>
                </div>
              </td></tr>
            ))}
          </tbody></table></div>
        )}
      </section>
      <section className="content-card">
        <h2>All shops</h2>
        {shops.length === 0 ? <div className="empty-state">No shops found.</div> : (
          <div className="table-wrapper"><table className="data-table"><thead><tr><th>Name</th><th>Status</th><th>Phone</th><th>Actions</th></tr></thead><tbody>
            {shops.map((shop) => (
              <tr key={shop.id}><td>{shop.name}</td><td>{shop.status}</td><td>{shop.phone}</td><td>
                {shop.status === "approved" && <button className="danger-button" onClick={() => act("suspend", shop.id)}>Suspend</button>}
                {shop.status === "suspended" && <button className="success-button" onClick={() => act("reactivate", shop.id)}>Reactivate</button>}
              </td></tr>
            ))}
          </tbody></table></div>
        )}
      </section>
    </main>
  );
}
