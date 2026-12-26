import { useState } from "react";
import { Link, useNavigate } from "react-router";
import AuthLayout from "../components/AuthLayout";
import ErrorMessage, { getApiError, getApiFieldErrors } from "../components/ErrorMessage";
import { shopService } from "../services/shopService";

export default function RegisterShop() {
  const navigate = useNavigate();
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const [fieldErrors, setFieldErrors] = useState({});
  const [form, setForm] = useState({
    name: "", address: "", phone: "", email: "", description: "",
    owner_name: "", owner_email: "", owner_username: "", owner_phone: "",
    password: "", password_confirmation: "",
  });

  const change = (event) => {
    const { name, value } = event.target;
    setForm((previous) => ({ ...previous, [name]: value }));
    setFieldErrors((previous) => ({ ...previous, [name]: undefined }));
    setError("");
  };

  const submit = async (event) => {
    event.preventDefault();
    setBusy(true);
    setError("");
    setFieldErrors({});
    try {
      const { data } = await shopService.registerApplication(form);
      navigate(`/shop-application/${data.data.shop.id}`);
    } catch (requestError) {
      setFieldErrors(getApiFieldErrors(requestError));
      setError(getApiError(requestError));
      setForm((previous) => ({ ...previous, password: "", password_confirmation: "" }));
    } finally {
      setBusy(false);
    }
  };

  const field = (name) => fieldErrors[name] ? <span className="field-error">{fieldErrors[name][0]}</span> : null;

  return (
    <AuthLayout>
      <div className="auth-form">
        <h2>Register a Repair Shop</h2>
        <p>The application will remain pending until approved by a Super Admin.</p>
        <form onSubmit={submit}>
          <label htmlFor="name">Shop name</label>
          <input id="name" name="name" value={form.name} onChange={change} required />
          {field("name")}
          <label htmlFor="address">Shop address</label>
          <input id="address" name="address" value={form.address} onChange={change} required />
          {field("address")}
          <label htmlFor="phone">Shop phone</label>
          <input id="phone" name="phone" value={form.phone} onChange={change} required />
          {field("phone")}
          <label htmlFor="email">Shop email (optional)</label>
          <input id="email" name="email" type="email" value={form.email} onChange={change} />
          {field("email")}
          <label htmlFor="description">Description (optional)</label>
          <textarea id="description" name="description" value={form.description} onChange={change} />
          <label htmlFor="owner_name">Owner full name</label>
          <input id="owner_name" name="owner_name" value={form.owner_name} onChange={change} required />
          {field("owner_name")}
          <label htmlFor="owner_email">Owner email</label>
          <input id="owner_email" name="owner_email" type="email" value={form.owner_email} onChange={change} required />
          {field("owner_email")}
          <label htmlFor="owner_username">Owner username (optional)</label>
          <input id="owner_username" name="owner_username" value={form.owner_username} onChange={change} />
          {field("owner_username")}
          <label htmlFor="owner_phone">Owner phone (optional)</label>
          <input id="owner_phone" name="owner_phone" value={form.owner_phone} onChange={change} />
          {field("owner_phone")}
          <label htmlFor="password">Password</label>
          <input id="password" name="password" type="password" value={form.password} onChange={change} minLength={8} required />
          {field("password")}
          <label htmlFor="password_confirmation">Confirm password</label>
          <input id="password_confirmation" name="password_confirmation" type="password" value={form.password_confirmation} onChange={change} minLength={8} required />
          {field("password_confirmation")}
          <ErrorMessage error={error} />
          <button className="primary-button full-width" disabled={busy}>{busy ? "Submitting..." : "Submit application"}</button>
        </form>
        <p className="auth-footer"><Link to="/login">Already have an account?</Link></p>
      </div>
    </AuthLayout>
  );
}
