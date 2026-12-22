import PageHeader from "../components/PageHeader";
import DataTable from "../components/DataTable";

import { customers } from "../data/mockData";

function Customers() {
  const columns = [
    { key: "id", label: "#" },
    { key: "name", label: "Name" },
    { key: "phone", label: "Phone" },
    { key: "email", label: "Email" }
  ];

  return (
    <section className="content-card">
      <PageHeader title="Customers" />

      <DataTable
        columns={columns}
        data={customers}
      />
    </section>
  );
}

export default Customers;