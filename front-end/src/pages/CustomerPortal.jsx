import { useEffect, useState } from "react";
import { Link, useNavigate } from "react-router";
import { repairService } from "../services/repairService";
import { customerService } from "../services/customerService";
import { useAuth } from "../context/AuthContext";
import ErrorMessage, { getApiError } from "../components/ErrorMessage";

export default function CustomerPortal() {
  const auth = useAuth();
  const navigate = useNavigate();
  const [tab, setTab] = useState("repairs");
  const [orders, setOrders] = useState([]);
  const [notifications, setNotifications] = useState([]);
  const [reviews, setReviews] = useState([]);
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);

  const load = async () => {
    setBusy(true); setError("");
    try {
      const [history, noticeData, reviewData] = await Promise.all([
        repairService.history({ per_page: 100 }),
        customerService.notifications.list({ per_page: 100 }),
        customerService.reviews.list({ per_page: 100 }),
      ]);
      setOrders(history.data.data.repair_orders || []);
      setNotifications(noticeData.data.data.notifications || []);
      setReviews(reviewData.data.data.reviews || []);
    } catch (requestError) {
      setError(getApiError(requestError));
    } finally {
      setBusy(false);
    }
  };

  useEffect(() => { load(); }, []);

  const submitReview = async (orderId) => {
    const rating = window.prompt("Rating from 1 to 5");
    if (!rating || Number(rating) < 1 || Number(rating) > 5) return;
    const comment = window.prompt("Review comment (optional)") || "";
    setError("");
    try { await customerService.reviews.create(orderId, { rating: Number(rating), comment }); await load(); }
    catch (requestError) { setError(getApiError(requestError)); }
  };

  const readNotification = async (notificationId) => {
    try { await customerService.notifications.read(notificationId); await load(); }
    catch (requestError) { setError(getApiError(requestError)); }
  };

  return (
    <main className="workspace-page">
      <header className="workspace-header">
        <div><p className="eyebrow">Customer</p><h1>Hello, {auth.user?.name || "customer"}</h1></div>
        <button className="secondary" onClick={async () => { await auth.logout(); navigate("/login"); }}>Logout</button>
      </header>
      <nav className="tab-nav" aria-label="Customer sections">
        {["repairs","notifications","reviews"].map((item) => <button key={item} className={tab === item ? "active" : ""} onClick={() => setTab(item)}>{item}</button>)}
      </nav>
      <ErrorMessage error={error} />
      {busy && <div className="loading-state">Loading account data...</div>}

      {tab === "repairs" && <section className="content-card">
        <h2>My repair history</h2>
        {orders.length === 0 ? <div className="empty-state">No repair orders are associated with this account.</div> : <div className="table-wrapper"><table className="data-table"><thead><tr><th>Code</th><th>Device</th><th>Status</th><th>Received</th><th>Review</th></tr></thead><tbody>{orders.map(order=><tr key={order.id}>
          <td><Link to={`/track/${order.tracking_code}`}>{order.tracking_code}</Link></td><td>{order.device?.brand} {order.device?.model}</td><td>{order.current_status?.replaceAll("_"," ")}</td><td>{order.received_at ? new Date(order.received_at).toLocaleDateString() : "-"}</td>
          <td>{order.current_status === "delivered" && !order.review ? <button className="text-button" onClick={()=>submitReview(order.id)}>Submit review</button> : order.review ? "Submitted" : "-"}</td>
        </tr>)}</tbody></table></div>}
      </section>}

      {tab === "notifications" && <section className="content-card">
        <div className="page-header"><h2>Notifications</h2><button className="text-button" onClick={async()=>{await customerService.notifications.readAll();await load();}}>Mark all read</button></div>
        {notifications.length === 0 ? <div className="empty-state">No notifications.</div> : notifications.map(item=><article className={`notification-item ${item.read_at ? "" : "unread"}`} key={item.id}>
          <div><strong>{item.title}</strong><p>{item.message}</p></div>{!item.read_at && <button className="text-button" onClick={()=>readNotification(item.id)}>Mark read</button>}
        </article>)}
      </section>}

      {tab === "reviews" && <section className="content-card">
        <h2>My reviews</h2>
        {reviews.length === 0 ? <div className="empty-state">No reviews submitted.</div> : <div className="table-wrapper"><table className="data-table"><thead><tr><th>Rating</th><th>Comment</th><th>Date</th></tr></thead><tbody>{reviews.map(review=><tr key={review.id}><td>{review.rating}/5</td><td>{review.comment || "-"}</td><td>{review.created_at ? new Date(review.created_at).toLocaleDateString() : "-"}</td></tr>)}</tbody></table></div>}
      </section>}
    </main>
  );
}
