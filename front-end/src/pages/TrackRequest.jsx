import { useEffect, useState } from "react";
import { useParams, Link } from "react-router";

import { CheckCircle2, Circle } from "lucide-react";

import ErrorMessage, { getApiError } from "../components/ErrorMessage";
import { repairService } from "../services/repairService";

const trackingSteps = [
  "Received",
  "Under Inspection",
  "Waiting Approval",
  "Under Repair",
  "Ready for Pickup"
];

function TrackRequest() {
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
  if (busy) return <div className="loading-state">Loading tracking details...</div>;
  if (error) return <ErrorMessage error={error} />;
  if (!request) return <div className="empty-state">Repair request not found.</div>;
  const statusLabels = { received:"Received", inspecting:"Under Inspection", waiting_for_parts:"Waiting Approval", repairing:"Under Repair", repaired:"Repaired", ready_for_pickup:"Ready for Pickup", delivered:"Delivered" };
  const currentStep = trackingSteps.indexOf(statusLabels[request.current_status] || "");

  return (
    <section className="content-card">
      <h2>Track Your Request</h2>

      <div className="tracking-steps">
        {trackingSteps.map((step, index) => (
          <div className="tracking-step" key={step}>
            {index <= currentStep ? (
              <CheckCircle2
                size={28}
                color="#0d9488"
              />
            ) : (
              <Circle
                size={28}
                color="#94a3b8"
              />
            )}

            <span>{step}</span>
          </div>
        ))}
      </div>

      <div className="request-summary">
        <div>
          <h3>Request #{request.tracking_code}</h3>

          <p>{request.device?.brand} {request.device?.model}</p>

          <p>{request.problem || "-"}</p>

          <p>Submitted: {request.created_at ? new Date(request.created_at).toLocaleDateString() : "-"}</p>
        </div>

        <Link
          to={`/customer/receipt/${request.tracking_code}`}
          className="primary-button"
        >
          View Receipt
        </Link>
      </div>
    </section>
  );
}

export default TrackRequest;