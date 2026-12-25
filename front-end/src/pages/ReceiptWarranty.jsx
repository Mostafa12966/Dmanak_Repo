import { useEffect, useState } from "react";
import { useParams } from "react-router";

import { ShieldCheck } from "lucide-react";

import ErrorMessage, { getApiError } from "../components/ErrorMessage";
import { repairService } from "../services/repairService";

function ReceiptWarranty() {
  const { id } = useParams();
  const [request, setRequest] = useState(null);
  const [busy, setBusy] = useState(true);
  const [error, setError] = useState("");
  useEffect(() => {
    repairService.track(id)
      .then(({ data: response }) => setRequest(response.data.repair_order))
      .catch((requestError) => setError(getApiError(requestError)))
      .finally(() => setBusy(false));
  }, [id]);
  if (busy) return <div className="loading-state">Loading receipt...</div>;
  if (error) return <ErrorMessage error={error} />;
  if (!request) return <div className="empty-state">Receipt not found.</div>;

  return (
    <div className="receipt-layout">
      <section className="content-card">
        <h2>Service Receipt</h2>

        <div className="receipt-row">
          <span>Ticket Number</span>
          <strong>#{request.tracking_code}</strong>
        </div>

        <div className="receipt-row">
          <span>Customer</span>
          <strong>{request.submitter_name}</strong>
        </div>

        <div className="receipt-row">
          <span>Device</span>
          <strong>{request.device?.brand} {request.device?.model}</strong>
        </div>

        <div className="receipt-row">
          <span>Service</span>
          <strong>{request.problem || "-"}</strong>
        </div>

        <div className="receipt-row">
          <span>Status</span>
          <strong>{request.current_status?.replaceAll("_", " ")}</strong>
        </div>

        <button
          type="button"
          className="primary-button full-width"
          onClick={() => window.print()}
        >
          Print Receipt
        </button>
      </section>

      <section className="content-card warranty-box">
        <ShieldCheck size={55} color="#0d9488" />

        <h2>Warranty</h2>

        {request.warranty ? (
          <p>Valid until {request.warranty.end_date}. {request.warranty.terms || ""}</p>
        ) : (
          <p>No warranty is attached to this repair.</p>
        )}
      </section>
    </div>
  );
}

export default ReceiptWarranty;