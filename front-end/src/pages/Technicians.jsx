import { useEffect, useState } from "react";
import { useParams } from "react-router";
import PageHeader from "../components/PageHeader";
import DataTable from "../components/DataTable";
import ErrorMessage, { getApiError, getApiFieldErrors } from "../components/ErrorMessage";
import { shopService } from "../services/shopService";

const EMPTY_FORM = { name: "", username: "", email: "" };

function Technicians() {
  const { shopId } = useParams();
  const [technicians, setTechnicians] = useState([]);
  const [invitations, setInvitations] = useState([]);
  const [form, setForm] = useState(EMPTY_FORM);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState("");
  const [fieldErrors, setFieldErrors] = useState({});
  const [success, setSuccess] = useState("");
  const [activationUrl, setActivationUrl] = useState("");
  const [search, setSearch] = useState("");

  const load = async () => {
    const [membershipsResponse, invitationsResponse] = await Promise.all([
      shopService.memberships.list(shopId, { per_page: 100 }),
      shopService.technicianInvitations.list(shopId),
    ]);
    setTechnicians((membershipsResponse.data.data.memberships || []).filter((membership) => membership.role === "technician"));
    setInvitations(invitationsResponse.data.data.invitations || []);
  };

  useEffect(() => {
    setLoading(true);
    load()
      .catch((requestError) => setError(getApiError(requestError)))
      .finally(() => setLoading(false));
  }, [shopId]);

  const change = (event) => {
    const { name, value } = event.target;
    setForm((previous) => ({ ...previous, [name]: value }));
    setFieldErrors((previous) => ({ ...previous, [name]: undefined }));
    setError("");
    setSuccess("");
  };

  const invite = async (event) => {
    event.preventDefault();
    setError("");
    setSuccess("");
    setActivationUrl("");
    setFieldErrors({});

    const email = form.email.trim();
    if (!form.name.trim()) {
      setFieldErrors({ name: ["Full name is required."] });
      return;
    }
    if (!email) {
      setFieldErrors({ email: ["Email is required."] });
      return;
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      setFieldErrors({ email: ["Please enter a valid email address."] });
      return;
    }

    setSaving(true);
    try {
      const payload = { email, name: form.name.trim() };
      if (form.username.trim()) {
        payload.username = form.username.trim();
      }
      const { data } = await shopService.technicianInvitations.create(shopId, payload);
      setSuccess("Technician invitation created. Share the activation link below.");
      setActivationUrl(data.data.activation_url || "");
      setForm(EMPTY_FORM);
      await load();
    } catch (requestError) {
      setFieldErrors(getApiFieldErrors(requestError));
      setError(getApiError(requestError));
    } finally {
      setSaving(false);
    }
  };

  const columns = [
    { key: "id", label: "#" },
    { key: "name", label: "Name", render: (_, row) => row.user?.name || "-" },
    { key: "email", label: "Email", render: (_, row) => row.user?.email || "-" },
    { key: "is_active", label: "Active", render: (value) => (value ? "Yes" : "No") },
  ];

  const invitationColumns = [
    { key: "email", label: "Invited email" },
    { key: "name", label: "Name" },
    { key: "status", label: "Status" },
    { key: "expires_at", label: "Expires", render: (value) => (value ? new Date(value).toLocaleString() : "-") },
  ];

  const keyword = search.trim().toLowerCase();
  const filteredTechnicians = keyword
    ? technicians.filter((technician) => (
      (technician.user?.name || "").toLowerCase().includes(keyword) ||
      (technician.user?.username || "").toLowerCase().includes(keyword) ||
      (technician.user?.email || "").toLowerCase().includes(keyword)
    ))
    : technicians;

  return (
    <section className="content-card">
      <PageHeader title="Technicians" />

      <input
        className="search-input"
        type="search"
        placeholder="Search by name, username or email..."
        value={search}
        onChange={(event) => setSearch(event.target.value)}
      />
      <ErrorMessage error={error} />
      {success && <div className="loading-state">{success}</div>}
      {activationUrl && (
        <div className="success-state">
          Activation link: <a href={activationUrl} target="_blank" rel="noreferrer">{activationUrl}</a>
        </div>
      )}
      <form className="inline-form" onSubmit={invite}>
        <input
          aria-label="Technician name"
          name="name"
          placeholder="Full name"
          value={form.name}
          onChange={change}
          required
        />
        {fieldErrors.name && <span className="field-error">{fieldErrors.name[0]}</span>}
        <input
          aria-label="Technician email"
          name="email"
          type="email"
          placeholder="Email"
          value={form.email}
          onChange={change}
          required
        />
        {fieldErrors.email && <span className="field-error">{fieldErrors.email[0]}</span>}
        <input
          aria-label="Technician username"
          name="username"
          placeholder="Username (optional)"
          value={form.username}
          onChange={change}
        />
        {fieldErrors.username && <span className="field-error">{fieldErrors.username[0]}</span>}
        <button className="primary" type="submit" disabled={saving}>
          {saving ? "Creating..." : "Create secure invitation"}
        </button>
      </form>

      {loading ? <div className="loading-state">Loading technicians...</div> :
        technicians.length === 0 ? <div className="empty-state">No technicians found.</div> :
          filteredTechnicians.length === 0 ? <div className="empty-state">No technicians match "{search.trim()}".</div> :
            <DataTable columns={columns} data={filteredTechnicians} />}

      <h3>Invitations</h3>
      {loading ? <div className="loading-state">Loading invitations...</div> :
        invitations.length === 0 ? <div className="empty-state">No invitations sent yet.</div> :
          <DataTable columns={invitationColumns} data={invitations} />}
    </section>
  );
}

export default Technicians;
