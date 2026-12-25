import { useEffect, useState } from "react";
import { Link, useParams } from "react-router";

import StatusBadge from "../components/StatusBadge";

import ErrorMessage, { getApiError } from "../components/ErrorMessage";
import { repairService } from "../services/repairService";

function RequestDetails() {
  const { shopId, id } = useParams();
  const [request, setRequest] = useState(null);
  const [busy, setBusy] = useState(true);
  const [error, setError] = useState("");
  useEffect(() => {
    repairService.get(shopId, id)
      .then(({ data: response }) => setRequest(response.data.repair_order))
      .catch((requestError) => setError(getApiError(requestError)))
      .finally(() => setBusy(false));
  }, [shopId, id]);
  if (busy) return <div className="loading-state">Loading repair request...</div>;
  if (error) return <ErrorMessage error={error} />;
  if (!request) return <div className="empty-state">Repair request not found.</div>;

  return (
    <section className="content-card">
      <Link to={`/shop/${shopId}/requests`}>
        ← Back to Requests
      </Link>

      <div className="page-header">
        <h2>Repair Ticket #{request.id}</h2>

        <StatusBadge status={request.current_status} />
      </div>

      <div className="details-grid">
        <div className="detail-box">
          <h3>Customer</h3>
          <p>{request.submitter_name}</p>
        </div>

        <div className="detail-box">
          <h3>Device</h3>
          <p>{request.device?.brand} {request.device?.model}</p>
        </div>

        <div className="detail-box">
          <h3>Issue Description</h3>
          <p>{request.problem || "-"}</p>
        </div>

        <div className="detail-box">
          <h3>Tracking Code</h3>
          <p>{request.tracking_code}</p>
        </div>
      </div>

    </section>
  );
}

export default RequestDetails;