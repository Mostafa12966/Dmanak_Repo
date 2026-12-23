import { NavLink } from "react-router";

import {
  LayoutDashboard,
  Users,
  Smartphone,
  ClipboardList,
  Wrench,
  ShieldCheck,
  LogOut
} from "lucide-react";

const adminLinks = [
  {
    label: "Dashboard",
    path: "/admin",
    icon: LayoutDashboard
  },
  {
    label: "Customers",
    path: "/admin/customers",
    icon: Users
  },
  {
    label: "Devices",
    path: "/admin/devices",
    icon: Smartphone
  },
  {
    label: "Repair Requests",
    path: "/admin/requests",
    icon: ClipboardList
  },
  {
    label: "Technicians",
    path: "/admin/technicians",
    icon: Wrench
  },
  {
    label: "Warranties",
    path: "/admin/warranties",
    icon: ShieldCheck
  }
];

const customerLinks = [
  {
    label: "My Dashboard",
    path: "/customer",
    icon: LayoutDashboard
  },
  {
    label: "My Requests",
    path: "/customer/track/1002",
    icon: ClipboardList
  },
  {
    label: "My Warranty",
    path: "/customer/receipt/1002",
    icon: ShieldCheck
  }
];

function Sidebar({ role = "admin" }) {
  const links = role === "admin" ? adminLinks : customerLinks;

  return (
    <aside className="sidebar">
      <div className="sidebar-brand">
        <ShieldCheck size={32} />

        <div>
          <h2>Damanak</h2>
          <span>Repair · Track · Trust</span>
        </div>
      </div>

      <nav className="sidebar-nav">
        {links.map(({ label, path, icon: Icon }) => (
          <NavLink
            key={path}
            to={path}
            end={path === "/admin" || path === "/customer"}
            className={({ isActive }) =>
              isActive
                ? "sidebar-link active"
                : "sidebar-link"
            }
          >
            <Icon size={18} />
            <span>{label}</span>
          </NavLink>
        ))}
      </nav>

      <NavLink to="/login" className="sidebar-link logout">
        <LogOut size={18} />
        <span>Logout</span>
      </NavLink>
    </aside>
  );
}

export default Sidebar;