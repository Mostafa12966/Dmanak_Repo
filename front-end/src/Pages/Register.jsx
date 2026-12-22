import { useState } from "react";

import { Link, useNavigate } from "react-router";

import AuthLayout from "../components/AuthLayout";

function Register() {
  const navigate = useNavigate();

  const [form, setForm] = useState({
    fullName: "",
    email: "",
    password: ""
  });

  const handleChange = (event) => {
    const { name, value } = event.target;

    setForm((previous) => ({
      ...previous,
      [name]: value
    }));
  };

  const handleSubmit = (event) => {
    event.preventDefault();

    // TODO: Send form values to the registration API.
    navigate("/login");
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

          <button className="primary-button full-width">
            Register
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