import { useParams } from "react-router";

import { ShieldCheck } from "lucide-react";

import { repairRequests } from "../data/mockData";

function ReceiptWarranty() {
  const { id } = useParams();

  const request = repairRequests.find(
    (item) => String(item.id) === id
  );

  if (!request) {
    return <p>Receipt not found.</p>;
  }

  return (
    <div className="receipt-layout">
      <section className="content-card">
        <h2>Service Receipt</h2>

        <div className="receipt-row">
          <span>Ticket Number</span>
          <strong>#{request.id}</strong>
        </div>

        <div className="receipt-row">
          <span>Customer</span>
          <strong>{request.customer}</strong>
        </div>

        <div className="receipt-row">
          <span>Device</span>
          <strong>{request.device}</strong>
        </div>

        <div className="receipt-row">
          <span>Service</span>
          <strong>{request.issue}</strong>
        </div>

        <div className="receipt-row">
          <span>Total Cost</span>
          <strong>{request.cost} EGP</strong>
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

        <p>
          Warranty information will appear here
          when available from the backend.
        </p>
      </section>
    </div>
  );
}

export default ReceiptWarranty;