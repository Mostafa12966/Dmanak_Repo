import { useState } from "react";

import { Link, useNavigate } from "react-router";

import AuthLayout from "../components/AuthLayout";
import ErrorMessage, { getApiError, getApiFieldErrors } from "../components/ErrorMessage";
import { useAuth } from "../context/AuthContext";

function Register() {
  const navigate = useNavigate();
  const auth = useAuth();
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);
  const [fieldErrors, setFieldErrors] = useState({});

  const [form, setForm] = useState({
    fullName: "",
    username: "",
    email: "",
    password: "",
    passwordConfirmation: ""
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
    if (!form.fullName.trim()) {
      setFieldErrors({ fullName: ["Name is required."] }); setBusy(false); return;
    }
    if (!form.email.trim()) {
      setFieldErrors({ email: ["Email is required."] }); setBusy(false); return;
    }
    if (!form.password) {
      setFieldErrors({ password: ["Password is required."] }); setBusy(false); return;
    }
    if (form.password !== form.passwordConfirmation) {
      setFieldErrors({ passwordConfirmation: ["Passwords do not match."] });
      setBusy(false);
      return;
    }
    try {
      await auth.register({
        name: form.fullName,
        username: form.username.trim() || undefined,
        email: form.email,
        password: form.password,
        password_confirmation: form.passwordConfirmation,
      });
      navigate("/customer");
    } catch (requestError) {
      const backendErrors = getApiFieldErrors(requestError);
      setFieldErrors({
        ...backendErrors,
        fullName: backendErrors.name,
        passwordConfirmation: backendErrors.password_confirmation,
        name: undefined,
        password_confirmation: undefined,
      });
      setError(getApiError(requestError));
      setForm((previous) => ({ ...previous, password: "", passwordConfirmation: "" }));
    } finally {
      setBusy(false);
    }
  };

  return (
    <AuthLayout>
      <div className="auth-form">
        <h2>Create Account</h2>

        <p>Start your journey with us</p>

        <form onSubmit={handleSubmit}>
          <label htmlFor="fullName">Full Name</label>

          <input
            id="fullName"
            name="fullName"
            type="text"
            value={form.fullName}
            onChange={handleChange}
            placeholder="Your full name"
            required
          />
          {fieldErrors.fullName && <span className="field-error">{fieldErrors.fullName[0]}</span>}

          <label htmlFor="username">Username (optional)</label>
          <input
            id="username"
            name="username"
            type="text"
            value={form.username}
            onChange={handleChange}
            placeholder="Choose a username"
          />
          {fieldErrors.username && <span className="field-error">{fieldErrors.username[0]}</span>}

          <label htmlFor="email">Email Address</label>

          <input
            id="email"
            name="email"
            type="email"
            value={form.email}
            onChange={handleChange}
            placeholder="Your email"
            required
          />
          {fieldErrors.email && <span className="field-error">{fieldErrors.email[0]}</span>}

          <label htmlFor="password">Password</label>

          <input
            id="password"
            name="password"
            type="password"
            value={form.password}
            onChange={handleChange}
            placeholder="Create password"
            minLength={8}
            required
          />
          {fieldErrors.password && <span className="field-error">{fieldErrors.password[0]}</span>}

          <label htmlFor="passwordConfirmation">Confirm Password</label>
          <input
            id="passwordConfirmation"
            name="passwordConfirmation"
            type="password"
            value={form.passwordConfirmation}
            onChange={handleChange}
            placeholder="Confirm password"
            minLength={8}
            required
          />
          {fieldErrors.passwordConfirmation && <span className="field-error">{fieldErrors.passwordConfirmation[0]}</span>}

          <ErrorMessage error={error} />

          <button className="primary-button full-width" disabled={busy}>
            {busy ? "Creating account..." : "Register"}
          </button>
        </form>

        <p className="auth-footer">
          Already have an account?{" "}
          <Link to="/login">Login</Link>
        </p>
      </div>
    </AuthLayout>
  );
}

export default Register;