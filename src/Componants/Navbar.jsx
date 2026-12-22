import { Bell, UserCircle } from "lucide-react";

function Navbar({ title = "Dashboard", user = "Admin" }) {
  return (
    <header className="navbar">
      <div>
        <h1>{title}</h1>
        <p>Welcome back, {user}!</p>
      </div>

      <div className="navbar-actions">
        <button
          type="button"
          className="icon-button"
          aria-label="Notifications"
        >
          <Bell size={20} />
        </button>

        <div className="navbar-user">
          <UserCircle size={28} />
          <span>{user}</span>
        </div>
      </div>
    </header>
  );
}

export default Navbar;