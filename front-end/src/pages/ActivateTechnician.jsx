import { useState } from "react";
import { useNavigate, useParams } from "react-router";
import AuthLayout from "../components/AuthLayout";
import ErrorMessage, { getApiError, getApiFieldErrors } from "../components/ErrorMessage";
import { useAuth } from "../context/AuthContext";

export default function ActivateTechnician() {
  const { token } = useParams();
  const navigate = useNavigate();
  const auth = useAuth();
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const [fieldErrors, setFieldErrors] = useState({});
  const [form, setForm] = useState({ username: "", password: "", password_confirmation: "" });

  const change = (event) => {
    const { name, value } = event.target;
    setForm((previous) => ({ ...previous, [name]: value }));
    setFieldErrors((previous) => ({ ...previous, [name]: undefined }));
  };

  const submit = async (event) => {
    event.preventDefault();
    setBusy(true);
    setError("");
    try {
      const data = auth.isAuthenticated
        ? await auth.acceptTechnicianInvitation(token)
        : await auth.activateTechnician(token, form);
      const membership = data.memberships?.[0];
      navigate(membership ? `/shop/${membership.shop_id}/technician` : "/unauthorized");
    } catch (requestError) {
      setFieldErrors(getApiFieldErrors(requestError));
      setError(getApiError(requestError));
      setForm((previous) => ({ ...previous, password: "", password_confirmation: "" }));
    } finally {
      setBusy(false);
    }
  };

  return (
    <AuthLayout>
      <div className="auth-form">
        <h2>{auth.isAuthenticated ? "Accept Technician Invitation" : "Activate Technician Account"}</h2>
        {auth.isAuthenticated && (
          <p>Signed in as {auth.user?.email}. Confirm acceptance to join this shop.</p>
        )}
        {!auth.isAuthenticated && (
          <p>If you already have an account, <button type="button" className="text-button" onClick={() => navigate("/login", { state: { from: `/activate-technician/${token}` } })}>log in first</button>, then return to this link.</p>
        )}
        <form onSubmit={submit}>
          {!auth.isAuthenticated && (
            <>
              <label htmlFor="username">Username (optional)</label>
              <input id="username" name="username" value={form.username} onChange={change} />
              {fieldErrors.username && <span className="field-error">{fieldErrors.username[0]}</span>}
              <label htmlFor="password">Password</label>
              <input id="password" name="password" type="password" value={form.password} onChange={change} minLength={8} required />
              {fieldErrors.password && <span className="field-error">{fieldErrors.password[0]}</span>}
              <label htmlFor="password_confirmation">Confirm password</label>
              <input id="password_confirmation" name="password_confirmation" type="password" value={form.password_confirmation} onChange={change} minLength={8} required />
              {fieldErrors.password_confirmation && <span className="field-error">{fieldErrors.password_confirmation[0]}</span>}
            </>
          )}
          <ErrorMessage error={error} />
          <button className="primary-button full-width" disabled={busy}>{busy ? "Processing..." : (auth.isAuthenticated ? "Accept invitation" : "Activate account")}</button>
        </form>
      </div>
    </AuthLayout>
  );
}
