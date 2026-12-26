import { useEffect, useState } from "react";
import { useParams } from "react-router";
import PageHeader from "../components/PageHeader";
import DataTable from "../components/DataTable";
import ErrorMessage, { getApiError } from "../components/ErrorMessage";
import { shopService } from "../services/shopService";
import { getApiFieldErrors } from "../components/ErrorMessage";

function Technicians() {
  const { shopId } = useParams();
  const [technicians, setTechnicians] = useState([]);
  const [busy, setBusy] = useState(true);
  const [error, setError] = useState("");
  const [email, setEmail] = useState("");
  const [fieldErrors, setFieldErrors] = useState({});
  const [invitations, setInvitations] = useState([]);
  const [success, setSuccess] = useState("");
  const [activationUrl, setActivationUrl] = useState("");
  useEffect(() => {
    Promise.all([
      shopService.memberships.list(shopId, { per_page: 100 }),
      shopService.technicianInvitations.list(shopId),
    ])
      .then(([membershipsResponse, invitationsResponse]) => {
        setTechnicians((membershipsResponse.data.data.memberships || []).filter((membership) => membership.role === "technician"));
        setInvitations(invitationsResponse.data.data.invitations || []);
      })
      .catch((requestError) => setError(getApiError(requestError)))
      .finally(() => setBusy(false));
  }, [shopId]);
  const columns = [
    { key: "id", label: "#" },
    { key: "name", label: "Name", render: (_, row) => row.user?.name || "-" },
    { key: "email", label: "Email", render: (_, row) => row.user?.email || "-" },
    { key: "is_active", label: "Active", render: (value) => value ? "Yes" : "No" },
  ];

  const invite = async (event) => {
    event.preventDefault();
    setBusy(true);
    setError("");
    setSuccess("");
    setFieldErrors({});
    if (!email.trim()) {
      setFieldErrors({ email: ["Email is required."] });
      setBusy(false);
      return;
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.trim())) {
      setFieldErrors({ email: ["Please enter a valid email address."] });
      setBusy(false);
      return;
    }
    try {
      const { data } = await shopService.technicianInvitations.create(shopId, { email: email.trim() });
      setSuccess("Technician invitation created. Share the activation link below.");
      setActivationUrl(data.data.activation_url);
      setEmail("");
      const [membershipsResponse, invitationsResponse] = await Promise.all([
        shopService.memberships.list(shopId, { per_page: 100 }),
        shopService.technicianInvitations.list(shopId),
      ]);
      setTechnicians((membershipsResponse.data.data.memberships || []).filter((membership) => membership.role === "technician"));
      setInvitations(invitationsResponse.data.data.invitations || []);
    } catch (requestError) {
      setFieldErrors(getApiFieldErrors(requestError));
      setError(getApiError(requestError));
    } finally {
      setBusy(false);
    }
  };

  return (
    <section className="content-card">
      <PageHeader title="Technicians" />
      <ErrorMessage error={error} />
      {success && <div className="loading-state">{success}</div>}
      {activationUrl && (
        <div className="success-state">
          Activation link: <a href={activationUrl} target="_blank" rel="noreferrer">{activationUrl}</a>
        </div>
      )}
      <form className="inline-form" onSubmit={invite}>
        <input aria-label="Technician name" placeholder="Full name" value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} required />
        <input aria-label="Technician email" type="email" placeholder="Email" value={form.email} onChange={(event) => setForm({ ...form, email: event.target.value })} required />
        <input aria-label="Technician username" placeholder="Username (optional)" value={form.username} onChange={(event) => setForm({ ...form, username: event.target.value })} />
        <button className="primary" type="submit" disabled={busy}>Create secure invitation</button>
      </form>
      {busy ? <div className="loading-state">Loading technicians...</div> :
        technicians.length === 0 ? <div className="empty-state">No technicians found.</div> :
          <DataTable columns={columns} data={technicians} />}
    </section>
  );
}

export default Technicians;