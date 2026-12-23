function StatCard({ title, value, icon: Icon, color = "blue" }) {
  return (
    <div className="stat-card">
      <div className={`stat-icon ${color}`}>
        {Icon && <Icon size={24} />}
      </div>

      <h2>{value}</h2>

      <p>{title}</p>
    </div>
  );
}

export default StatCard;