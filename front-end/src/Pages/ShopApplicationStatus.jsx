import { useEffect, useState } from "react";
import { Link, useParams } from "react-router";
import ErrorMessage, { getApiError } from "../components/ErrorMessage";
import { shopService } from "../services/shopService";

export default function ShopApplicationStatus() {
  const { shopId } = useParams();
  const [shop, setShop] = useState(null);
  const [busy, setBusy] = useState(true);
  const [error, setError] = useState("");

  useEffect(() => {
    shopService.applicationStatus(shopId)
      .then(({ data }) => setShop(data.data.shop))
      .catch((requestError) => setError(getApiError(requestError)))
      .finally(() => setBusy(false));
  }, [shopId]);

  return (
    <main className="public-tracking">
      <section className="content-card">
        <h1>Shop application status</h1>
        {busy && <div className="loading-state">Loading application...</div>}
        <ErrorMessage error={error} />
        {shop && (
          <>
            <p><strong>Shop:</strong> {shop.name}</p>
            <p><strong>Status:</strong> {shop.status}</p>
            {shop.status === "pending" && <p>Your application is awaiting Super Admin approval.</p>}
            {shop.status === "approved" && <p>Your shop is approved. You can now log in as Shop Admin.</p>}
            {shop.status === "rejected" && <p>Application rejected: {shop.rejection_reason || "No reason provided."}</p>}
            {shop.status === "suspended" && <p>This shop is currently suspended.</p>}
          </>
        )}
        <Link className="primary-button" to="/login">Continue to login</Link>
      </section>
    </main>
  );
}
