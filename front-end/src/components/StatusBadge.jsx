const STATUS_VARIANTS = {
  received: "info",
  inspecting: "info",
  waiting_for_parts: "warning",
  repairing: "info",
  repaired: "success",
  ready_for_pickup: "success",
  delivered: "success",
  pending: "warning",
  approved: "success",
  rejected: "danger",
  suspended: "danger",
  active: "success",
  expired: "danger",
  accepted: "success",
  revoked: "danger",
};

const STATUS_LABELS = {
  received: "Received",
  inspecting: "Inspecting",
  waiting_for_parts: "Waiting for parts",
  repairing: "Repairing",
  repaired: "Repaired",
  ready_for_pickup: "Ready for pickup",
  delivered: "Delivered",
  pending: "Pending",
  approved: "Approved",
  rejected: "Rejected",
  suspended: "Suspended",
  active: "Active",
  expired: "Expired",
  accepted: "Accepted",
  revoked: "Revoked",
};

// The API sends lowercase snake_case ("ready_for_pickup"); older screens passed
// Title Case ("Ready for Pickup"). Normalise both to one key.
function normalise(status) {
  return String(status ?? "").trim().toLowerCase().replaceAll(" ", "_");
}

function StatusBadge({ status }) {
  const key = normalise(status);
  const variant = STATUS_VARIANTS[key] || "default";
  const label = STATUS_LABELS[key] || (key ? key.replaceAll("_", " ") : "Unknown");

  return (
    <span className={`status-badge ${variant}`}>
      {label}
    </span>
  );
}

export default StatusBadge;
