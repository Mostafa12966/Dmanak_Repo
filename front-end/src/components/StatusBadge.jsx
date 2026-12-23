function StatusBadge({ status }) {
  const statusClasses = {
    Pending: "warning",
    "Under Repair": "info",
    "Under Inspection": "info",
    Completed: "success",
    Delivered: "success",
    "Ready for Pickup": "success",
    Active: "success",
    Expired: "danger"
  };

  const variant = statusClasses[status] || "default";

  return (
    <span className={`status-badge ${variant}`}>
      {status}
    </span>
  );
}

export default StatusBadge;