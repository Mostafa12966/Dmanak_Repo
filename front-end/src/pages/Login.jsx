import { useState } from "react";

import { Link, useLocation, useNavigate } from "react-router";

import AuthLayout from "../components/AuthLayout";
import ErrorMessage, { getApiError, getApiFieldErrors } from "../components/ErrorMessage";
import { useAuth } from "../context/AuthContext";

function Login() {
  const navigate = useNavigate();
  const location = useLocation();
  const auth = useAuth();
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);
  const [fieldErrors, setFieldErrors] = useState({});

  const [form, setForm] = useState({
    email: "",
    password: ""
  });

  const handleChange = (event) => {
    const { name, value } = event.target;

    setForm((previous) => ({
      ...previous,
      [name]: value
    }));
    setFieldErrors((previous) => ({ ...previous, [name]: undefined }));
    setError("");
  };

  const handleSubmit = async (event) => {
    event.preventDefault();
    setBusy(true);
    setError("");
    setFieldErrors({});
    if (!form.email.trim()) {
      setFieldErrors({ email: ["Email or username is required."] });
      setBusy(false);
      return;
    }
    if (!form.password) {
      setFieldErrors({ password: ["Password is required."] });
      setBusy(false);
      return;
    }
    try {
      const data = await auth.login(form);
      if (location.state?.from) {
        navigate(location.state.from);
        return;
      }
      if (data.user.is_super_admin) {
        navigate("/admin");
      } else if (data.applications?.length) {
        navigate(`/shop-application/${data.applications[0].shop_id}`);
      } else if (data.memberships?.length) {
        const membership = data.memberships[0];
        if (membership.role === "technician") {
          navigate(`/shop/${membership.shop_id}/technician`);
        } else {
          navigate(`/shop/${membership.shop_id}`);
        }
      } else {
        navigate("/customer");
      }
    } catch (requestError) {
      setFieldErrors(getApiFieldErrors(requestError));
      setError(getApiError(requestError));
      setForm((previous) => ({ ...previous, password: "" }));
    } finally {
      setBusy(false);
    }
  };

  return (
    <AuthLayout>
      <div className="auth-form">
        <h2>Welcome Back!</h2>

        <p>Login to your account</p>

        <form onSubmit={handleSubmit}>
          <label htmlFor="email">Email or username</label>

          <input
            id="email"
            type="text"
            name="email"
            autoComplete="username"
            value={form.email}
            onChange={handleChange}
            placeholder="Enter your email or username"
            required
          />
          {fieldErrors.email && <span className="field-error">{fieldErrors.email[0]}</span>}

          <label htmlFor="password">Password</label>

          <input
            id="password"
            type="password"
            name="password"
            value={form.password}
            onChange={handleChange}
            placeholder="Enter your password"
            required
          />
          {fieldErrors.password && <span className="field-error">{fieldErrors.password[0]}</span>}

          <ErrorMessage error={error} />

          <button className="primary-button full-width" disabled={busy}>
            {busy ? "Signing in..." : "Login"}
          </button>
        </form>

        <p className="auth-footer">
          Don't have an account?{" "}
          <Link to="/register">Sign Up</Link>
        </p>
        <p className="auth-footer">
          <Link to="/register-shop">Register a repair shop</Link>
        </p>
      </div>
    </AuthLayout>
  );
}

export default Login;