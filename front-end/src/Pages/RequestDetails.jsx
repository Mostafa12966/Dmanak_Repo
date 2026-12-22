import { Link, useParams } from "react-router";

import StatusBadge from "../components/StatusBadge";

import { repairRequests } from "../data/mockData";

function RequestDetails() {
  const { id } = useParams();

  const request = repairRequests.find(
    (item) => String(item.id) === id
  );

  if (!request) {
    return <p>Request not found.</p>;
  }

  return (
    <section className="content-card">
      <Link to="/admin/requests">
        ← Back to Requests
      </Link>

      <div className="page-header">
        <h2>Repair Ticket #{request.id}</h2>

        <StatusBadge status={request.status} />
      </div>

      <div className="details-grid">
        <div className="detail-box">
          <h3>Customer</h3>
          <p>{request.customer}</p>
        </div>

        <div className="detail-box">
          <h3>Device</h3>
          <p>{request.device}</p>
        </div>

        <div className="detail-box">
          <h3>Issue Description</h3>
          <p>{request.issue}</p>
        </div>

        <div className="detail-box">
          <h3>Estimated Cost</h3>
          <p>{request.cost} EGP</p>
        </div>
      </div>

      <div className="button-group">
        <button
          type="button"
          className="success-button"
        >
          Approve Repair
        </button>

        <button
          type="button"
          className="danger-button"
        >
          Reject
        </button>
      </div>
    </section>
  );
}

export default RequestDetails;