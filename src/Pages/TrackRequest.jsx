import { useParams, Link } from "react-router";

import { CheckCircle2, Circle } from "lucide-react";

import { repairRequests } from "../data/mockData";

const trackingSteps = [
  "Received",
  "Under Inspection",
  "Waiting Approval",
  "Under Repair",
  "Ready for Pickup"
];

function TrackRequest() {
  const { id } = useParams();

  const request = repairRequests.find(
    (item) => String(item.id) === id
  );

  if (!request) {
    return <p>Request not found.</p>;
  }

  const currentStep = trackingSteps.indexOf(request.status);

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
          <h3>Request #{request.id}</h3>

          <p>{request.device}</p>

          <p>{request.issue}</p>

          <p>Submitted: {request.date}</p>
        </div>

        <Link
          to={`/customer/receipt/${request.id}`}
          className="primary-button"
        >
          View Receipt
        </Link>
      </div>
    </section>
  );
}

export default TrackRequest;