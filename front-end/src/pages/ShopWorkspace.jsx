import { useEffect, useState } from "react";
import { useNavigate, useParams } from "react-router";
import { shopService } from "../services/shopService";
import { repairService } from "../services/repairService";
import { useAuth } from "../context/AuthContext";
import ErrorMessage, { getApiError, getApiFieldErrors } from "../components/ErrorMessage";

const statuses = ["received","inspecting","waiting_for_parts","repairing","repaired","ready_for_pickup","delivered"];

export default function ShopWorkspace() {
  const { shopId } = useParams();
  const auth = useAuth();
  const navigate = useNavigate();
  const membership = auth.memberships.find((item) => String(item.shop_id) === String(shopId));
  const [tab, setTab] = useState("orders");
  const [shop, setShop] = useState(null);
  const [devices, setDevices] = useState([]);
  const [orders, setOrders] = useState([]);
  const [memberships, setMemberships] = useState([]);
  const [error, setError] = useState("");
  const [fieldErrors, setFieldErrors] = useState({});
  const [devicesLoading, setDevicesLoading] = useState(true);
  const [deviceError, setDeviceError] = useState("");
  const [busy, setBusy] = useState(false);
  const [deviceForm, setDeviceForm] = useState({ device_type:"", brand:"", model:"", serial_number:"" });
  const [orderForm, setOrderForm] = useState({ device_id:"", submitter_name:"", submitter_phone:"", submitter_email:"", problem:"", technician_membership_id:"" });
  const [shopForm, setShopForm] = useState({ name:"", phone:"", email:"", address:"" });
  const [membershipForm, setMembershipForm] = useState({ identifier:"", role:"technician", is_active:true });

  const load = async () => {
    setBusy(true); setError(""); setDeviceError(""); setDevicesLoading(true);
    try {
      const [shopResponse, devicesResponse, ordersResponse] = await Promise.all([
        shopService.get(shopId),
        shopService.devices.list(shopId, { per_page: 100 }),
        repairService.list(shopId, { per_page: 100 }),
      ]);
      setShop(shopResponse.data.data.shop);
      setShopForm({
        name: shopResponse.data.data.shop.name || "",
        phone: shopResponse.data.data.shop.phone || "",
        email: shopResponse.data.data.shop.email || "",
        address: shopResponse.data.data.shop.address || "",
      });
      setDevices(devicesResponse.data.data.devices || []);
      setOrders(ordersResponse.data.data.repair_orders || []);
      if (membership?.role === "shop_admin") {
        const membershipsResponse = await shopService.memberships.list(shopId, { per_page: 100 });
        setMemberships(membershipsResponse.data.data.memberships || []);
      }
    } catch (requestError) {
      setError(getApiError(requestError));
      setDeviceError("Unable to load devices for this shop. Please try again.");
    } finally {
      setBusy(false);
      setDevicesLoading(false);
    }
  };

  useEffect(() => { load(); }, [shopId]);

  const createDevice = async (event) => {
    event.preventDefault(); setError("");
    try { await shopService.devices.create(shopId, deviceForm); setDeviceForm({ device_type:"", brand:"", model:"", serial_number:"" }); await load(); }
    catch (requestError) { setError(getApiError(requestError)); }
  };

  const createOrder = async (event) => {
    event.preventDefault();
    setError("");
    setFieldErrors({});
    if (!orderForm.device_id) {
      setFieldErrors({ device_id: ["Select a device before creating the repair."] });
      setError("Select a device before creating the repair.");
      return;
    }
    const payload = { ...orderForm, device_id: Number(orderForm.device_id), technician_membership_id: orderForm.technician_membership_id ? Number(orderForm.technician_membership_id) : null };
    try { await repairService.create(shopId, payload); setOrderForm({ device_id:"", submitter_name:"", submitter_phone:"", submitter_email:"", problem:"", technician_membership_id:"" }); await load(); }
    catch (requestError) { setFieldErrors(getApiFieldErrors(requestError)); setError(getApiError(requestError)); }
  };

  const updateStatus = async (orderId, status) => {
    setError("");
    try { await repairService.updateStatus(shopId, orderId, { status }); await load(); }
    catch (requestError) { setError(getApiError(requestError)); }
  };

  const createWarranty = async (orderId) => {
    setError("");
    try {
      await shopService.warranties.create(shopId, orderId, { duration_days: 365, start_date: new Date().toISOString().slice(0, 10), terms: "Parts and labor coverage." });
      await load();
    } catch (requestError) { setError(getApiError(requestError)); }
  };

  const updateShop = async (event) => {
    event.preventDefault();
    setError("");
    try {
      await shopService.update(shopId, shopForm);
      await load();
    } catch (requestError) {
      setError(getApiError(requestError));
    }
  };

  const createMembership = async (event) => {
    event.preventDefault();
    setError("");
    setFieldErrors({});
    const identifier = membershipForm.identifier.trim();
    if (!identifier) {
      setFieldErrors({ identifier: ["Enter the email or username of an existing account."] });
      setError("Enter the email or username of an existing account.");
      return;
    }
    try {
      // The server resolves this to an account: an email if it contains @,
      // otherwise a username.
      await shopService.memberships.create(shopId, {
        identifier,
        role: membershipForm.role,
        is_active: membershipForm.is_active,
      });
      setMembershipForm({ identifier:"", role:"technician", is_active:true });
      await load();
    } catch (requestError) {
      setFieldErrors(getApiFieldErrors(requestError));
      setError(getApiError(requestError));
    }
  };

  return (
    <main className="workspace-page">
      <header className="workspace-header">
        <div><p className="eyebrow">{membership?.role?.replace("_", " ")}</p><h1>{shop?.name || "Shop workspace"}</h1></div>
        <button className="secondary" onClick={async () => { await auth.logout(); navigate("/login"); }}>Logout</button>
      </header>
      <nav className="tab-nav" aria-label="Shop sections">
        {["orders","devices","staff","profile"].map((item) => <button key={item} className={tab === item ? "active" : ""} onClick={() => setTab(item)}>{item}</button>)}
      </nav>
      <ErrorMessage error={error} />
      {busy && <div className="loading-state">Loading shop data...</div>}

      {tab === "orders" && (
        <section className="content-card">
          <h2>Repair orders</h2>
          <form className="inline-form" onSubmit={createOrder}>
            <label>
              <span>Select Device *</span>
              <select
                aria-label="Select Device"
                aria-invalid={Boolean(fieldErrors.device_id)}
                value={orderForm.device_id}
                onChange={(e)=>{ setOrderForm({...orderForm,device_id:e.target.value}); setFieldErrors((current)=>({...current, device_id: undefined})); }}
                required
                disabled={devicesLoading || devices.length === 0}
              >
                <option value="">Select device</option>
                {devices.map(d=><option value={d.id} key={d.id}>{d.device_type ? `${d.device_type}: ` : ""}{d.brand} {d.model}{d.serial_number ? ` (${d.serial_number})` : ""}</option>)}
              </select>
            </label>
            {fieldErrors.device_id?.[0] && <div className="field-error" role="alert">{fieldErrors.device_id[0]}</div>}
            {devicesLoading && <div className="loading-state">Loading devices...</div>}
            {deviceError && <ErrorMessage error={deviceError} />}
            {!devicesLoading && !deviceError && devices.length === 0 && (
              <div className="empty-state">No devices are registered for this shop. Register a device before creating a repair order.</div>
            )}
            <input placeholder="Submitter name" value={orderForm.submitter_name} onChange={(e)=>setOrderForm({...orderForm,submitter_name:e.target.value})} required />
            <input placeholder="Submitter phone" value={orderForm.submitter_phone} onChange={(e)=>setOrderForm({...orderForm,submitter_phone:e.target.value})} required />
            <input placeholder="Email (optional)" type="email" value={orderForm.submitter_email} onChange={(e)=>setOrderForm({...orderForm,submitter_email:e.target.value})} />
            <select aria-label="Technician" value={orderForm.technician_membership_id} onChange={(e)=>setOrderForm({...orderForm,technician_membership_id:e.target.value})}><option value="">Unassigned</option>{memberships.filter(m=>m.role==="technician").map(m=><option value={m.id} key={m.id}>{m.user?.name || `Technician ${m.id}`}</option>)}</select>
            <textarea placeholder="Problem" value={orderForm.problem} onChange={(e)=>setOrderForm({...orderForm,problem:e.target.value})} required />
            <button className="primary" type="submit">Create repair</button>
          </form>
          {orders.length === 0 ? <div className="empty-state">No repair orders.</div> : (
            <div className="table-wrapper"><table className="data-table"><thead><tr><th>Code</th><th>Customer</th><th>Device</th><th>Status</th><th>Update</th><th>Warranty</th></tr></thead><tbody>{orders.map(order=><tr key={order.id}>
              <td>{order.tracking_code}</td><td>{order.submitter_name}</td><td>{order.device?.brand} {order.device?.model}</td><td>{order.current_status?.replaceAll("_"," ")}</td>
              <td><select aria-label={`Status for ${order.tracking_code}`} defaultValue={order.current_status} onChange={(e)=>updateStatus(order.id,e.target.value)}>{statuses.map(status=><option key={status} value={status}>{status.replaceAll("_"," ")}</option>)}</select></td>
              <td><button className="text-button" onClick={()=>createWarranty(order.id)}>{order.warranty ? "Replace?" : "Create 365d"}</button></td>
            </tr>)}</tbody></table></div>
          )}
        </section>
      )}

      {tab === "devices" && (
        <section className="content-card">
          <h2>Devices</h2>
          <form className="inline-form" onSubmit={createDevice}>
            <input placeholder="Device type" value={deviceForm.device_type} onChange={(e)=>setDeviceForm({...deviceForm,device_type:e.target.value})} required />
            <input placeholder="Brand" value={deviceForm.brand} onChange={(e)=>setDeviceForm({...deviceForm,brand:e.target.value})} required />
            <input placeholder="Model" value={deviceForm.model} onChange={(e)=>setDeviceForm({...deviceForm,model:e.target.value})} required />
            <input placeholder="Serial (optional)" value={deviceForm.serial_number} onChange={(e)=>setDeviceForm({...deviceForm,serial_number:e.target.value})} />
            <button className="primary" type="submit">Add device</button>
          </form>
          {devices.length === 0 ? <div className="empty-state">No devices.</div> : <div className="table-wrapper"><table className="data-table"><thead><tr><th>Type</th><th>Brand</th><th>Model</th><th>Serial</th></tr></thead><tbody>{devices.map(d=><tr key={d.id}><td>{d.device_type}</td><td>{d.brand}</td><td>{d.model}</td><td>{d.serial_number || "-"}</td></tr>)}</tbody></table></div>}
        </section>
      )}

      {tab === "staff" && (
        <section className="content-card">
          <h2>Memberships</h2>
          {membership?.role !== "shop_admin" ? <div className="empty-state">Only Shop Admins can manage memberships.</div> : (
            <>
              <form className="inline-form" onSubmit={createMembership}>
                <input
                  aria-label="Email or username"
                  type="text"
                  autoComplete="off"
                  placeholder="Email or username of an existing account"
                  aria-invalid={Boolean(fieldErrors.identifier)}
                  value={membershipForm.identifier}
                  onChange={(e)=>{ setMembershipForm({...membershipForm,identifier:e.target.value}); setFieldErrors((current)=>({...current, identifier: undefined})); }}
                  required
                />
                {fieldErrors.identifier?.[0] && <div className="field-error" role="alert">{fieldErrors.identifier[0]}</div>}
                <select aria-label="Membership role" value={membershipForm.role} onChange={(e)=>setMembershipForm({...membershipForm,role:e.target.value})}><option value="technician">Technician</option><option value="shop_admin">Shop Admin</option></select>
                <button className="primary" type="submit">Add membership</button>
              </form>
              {memberships.length === 0 ? <div className="empty-state">No staff memberships.</div> : <div className="table-wrapper"><table className="data-table"><thead><tr><th>User</th><th>Role</th><th>Active</th></tr></thead><tbody>{memberships.map(m=><tr key={m.id}><td>{m.user?.name || m.user_id}</td><td>{m.role}</td><td>{m.is_active ? "Yes":"No"}</td></tr>)}</tbody></table></div>}
            </>
          )}
        </section>
      )}

      {tab === "profile" && (
        <section className="content-card">
          <h2>Shop profile</h2>
          {membership?.role !== "shop_admin" ? <div className="empty-state">Only Shop Admins can update shop profile.</div> : (
            <form className="inline-form" onSubmit={updateShop}>
              <input aria-label="Shop name" value={shopForm.name} onChange={(e)=>setShopForm({...shopForm,name:e.target.value})} required />
              <input aria-label="Phone" value={shopForm.phone} onChange={(e)=>setShopForm({...shopForm,phone:e.target.value})} required />
              <input aria-label="Email" type="email" value={shopForm.email} onChange={(e)=>setShopForm({...shopForm,email:e.target.value})} />
              <textarea aria-label="Address" value={shopForm.address} onChange={(e)=>setShopForm({...shopForm,address:e.target.value})} required />
              <button className="primary" type="submit">Save shop</button>
            </form>
          )}
        </section>
      )}
    </main>
  );
}
