import { useCallback, useEffect, useState } from "react";
import { Link, useParams } from "react-router";
import AuthLayout from "../components/AuthLayout";
import ErrorMessage, { getApiError } from "../components/ErrorMessage";
import StatusBadge from "../components/StatusBadge";
import { shopService } from "../services/shopService";

const STATUS_NOTES = {
  pending: "Your application is waiting for a Super Admin to review it. You can log in once it is approved.",
  approved: "Your shop is approved. Log in with the owner account you registered to open the shop workspace.",
  rejected: "Your application was rejected. The reason is shown below.",
  suspended: "This shop is suspended by a Super Admin. Staff operations are paused until it is reactivated.",
};

export default function ShopApplicationStatus() {
  const { shopId } = useParams();
  const [shop, setShop] = useState(null);
  const [busy, setBusy] = useState(true);
  const [error, setError] = useState("");

  const load = useCallback(async () => {
    setBusy(true);
    setError("");
    try {
      const { data } = await shopService.applicationStatus(shopId);
      setShop(data.data.shop);
    } catch (requestError) {
      setError(getApiError(requestError));
    } finally {
      setBusy(false);
    }
  }, [shopId]);

  useEffect(() => { load(); }, [load]);

  return (
    <AuthLayout>
      <div className="auth-form">
        <h2>Shop application</h2>
        {busy && <div className="loading-state">Checking your application...</div>}
        <ErrorMessage error={error} />
        {!busy && !error && shop && (
          <>
            <div className="receipt-row">
              <span>Shop</span>
              <strong>{shop.name}</strong>
            </div>
            <div className="receipt-row">
              <span>Status</span>
              <strong><StatusBadge status={shop.status} /></strong>
            </div>
            <div className="receipt-row">
              <span>Submitted</span>
              <strong>{shop.created_at ? new Date(shop.created_at).toLocaleDateString() : "-"}</strong>
            </div>
            <div className="receipt-row">
              <span>Phone</span>
              <strong>{shop.phone || "-"}</strong>
            </div>
            <div className="receipt-row">
              <span>Address</span>
              <strong>{shop.address || "-"}</strong>
            </div>
            {shop.status === "rejected" && shop.rejection_reason && (
              <div className="error-state" role="alert">{shop.rejection_reason}</div>
            )}
            <p>{STATUS_NOTES[shop.status] || ""}</p>
            <button type="button" className="secondary" onClick={load} disabled={busy}>
              Refresh status
            </button>
          </>
        )}
        <p className="auth-footer">
          <Link to="/login">Go to login</Link>
        </p>
      </div>
    </AuthLayout>
  );
}
