import { useEffect, useState } from "react";
import { Link, useParams } from "react-router";
import { repairService } from "../services/repairService";
import ErrorMessage, { getApiError } from "../components/ErrorMessage";

export default function PublicTracking() {
  const { code } = useParams();
  const [order, setOrder] = useState(null);
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(Boolean(code));

  useEffect(() => {
    if (!code) return;
    setBusy(true);
    setError("");
    repairService.track(code)
      .then(({ data }) => setOrder(data.data.repair_order))
      .catch((requestError) => setError(getApiError(requestError)))
      .finally(() => setBusy(false));
  }, [code]);

  return (
    <main className="public-tracking">
      <Link to="/" className="back-link">Back to Damanak</Link>
      <section className="content-card">
        <h1>Repair tracking</h1>
        <ErrorMessage error={error} />
        {busy && <div className="loading-state">Loading repair status...</div>}
        {!busy && !error && !order && <div className="empty-state">Repair not found.</div>}
        {order && (
          <>
            <p><strong>Tracking code:</strong> {order.tracking_code}</p>
            <p><strong>Status:</strong> {order.current_status?.replaceAll("_", " ")}</p>
            <div className="timeline">
              {(order.status_history || []).map((item) => (
                <div className="timeline-item" key={item.id}>
                  <strong>{item.status.replaceAll("_", " ")}</strong>
                  {item.notes && <p>{item.notes}</p>}
                  {item.created_at && <small>{new Date(item.created_at).toLocaleString()}</small>}
                </div>
              ))}
            </div>
          </>
        )}
      </section>
    </main>
  );
}
