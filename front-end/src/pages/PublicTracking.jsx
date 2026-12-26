import { useEffect, useState } from "react";
import { Link, useParams } from "react-router";
import { repairService } from "../services/repairService";
import { shopService } from "../services/shopService";
import ErrorMessage, { getApiError } from "../components/ErrorMessage";

export default function PublicTracking() {
  const { code } = useParams();
  const [order, setOrder] = useState(null);
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(Boolean(code));
  const [warrantyForm, setWarrantyForm] = useState({ warranty_code:"", phone:"" });
  const [warranty, setWarranty] = useState(null);
  const [warrantyError, setWarrantyError] = useState("");
  const [warrantyBusy, setWarrantyBusy] = useState(false);

  const lookupWarranty = async (event) => {
    event.preventDefault();
    setWarrantyBusy(true);
    setWarrantyError("");
    setWarranty(null);
    try {
      const { data } = await shopService.warranties.lookup(warrantyForm);
      setWarranty(data.data.warranty);
    } catch (requestError) {
      setWarrantyError(getApiError(requestError));
    } finally {
      setWarrantyBusy(false);
    }
  };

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
      <section className="content-card">
        <h2>Warranty lookup</h2>
        <form className="inline-form" onSubmit={lookupWarranty}>
          <input
            aria-label="Warranty code"
            placeholder="Warranty code"
            value={warrantyForm.warranty_code}
            onChange={(event) => setWarrantyForm({...warrantyForm, warranty_code:event.target.value})}
            required
          />
          <input
            aria-label="Phone number"
            placeholder="Matching phone number"
            value={warrantyForm.phone}
            onChange={(event) => setWarrantyForm({...warrantyForm, phone:event.target.value})}
            required
          />
          <button className="primary" type="submit" disabled={warrantyBusy}>
            {warrantyBusy ? "Checking..." : "Look up warranty"}
          </button>
        </form>
        <ErrorMessage error={warrantyError} />
        {warranty && (
          <div className="warranty-summary">
            <strong>{warranty.warranty_code}</strong>
            <span>Status: {warranty.status}</span>
            <span>Ends: {warranty.end_date}</span>
            {warranty.device && <span>Device: {warranty.device.brand} {warranty.device.model}</span>}
          </div>
        )}
      </section>
    </main>
  );
}
