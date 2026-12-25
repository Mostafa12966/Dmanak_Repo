import { useState } from "react";
import { Link, useNavigate } from "react-router";
import { ShieldCheck, Wrench, MapPin } from "lucide-react";

export default function Landing() {
  const [code, setCode] = useState("");
  const navigate = useNavigate();

  return (
    <main className="landing-page">
      <nav className="landing-nav">
        <div className="brand"><ShieldCheck size={28} /><strong>Damanak</strong></div>
        <div>
          <Link to="/login" className="secondary">Login</Link>
          <Link to="/register-shop" className="secondary">Register shop</Link>
          <Link to="/register" className="primary">Create account</Link>
        </div>
      </nav>

      <section className="hero">
        <div>
          <p className="eyebrow">Device repair, made transparent</p>
          <h1>Track every repair with confidence.</h1>
          <p>Customers and repair shops share one clear, secure repair workflow.</p>
          <form className="tracking-search" onSubmit={(event) => {
            event.preventDefault();
            if (code.trim()) navigate(`/track/${encodeURIComponent(code.trim())}`);
          }}>
            <input aria-label="Tracking code" value={code} onChange={(event) => setCode(event.target.value)} placeholder="Enter tracking code, e.g. DM-..." required />
            <button className="primary" type="submit">Track repair</button>
          </form>
        </div>
        <div className="hero-art"><Wrench size={72} /><MapPin size={38} /></div>
      </section>

      <section className="feature-grid">
        <article><Wrench /><h2>Reliable workflows</h2><p>Real repair statuses, assignments, warranties, and history.</p></article>
        <article><ShieldCheck /><h2>Role-based access</h2><p>Super admins, shop admins, technicians, and customers stay isolated.</p></article>
        <article><MapPin /><h2>Public tracking</h2><p>Track approved repair progress with a code, no account required.</p></article>
      </section>
    </main>
  );
}
