import { ShieldCheck } from "lucide-react";

function AuthLayout({ children }) {
  return (
    <div className="auth-container">
      <div className="auth-brand">
        <ShieldCheck size={65} />

        <h1>Damanak</h1>

        <p>Repair · Track · Trust</p>

        <span>Your device, our care</span>
      </div>

      <div className="auth-content">
        {children}
      </div>
    </div>
  );
}

export default AuthLayout;