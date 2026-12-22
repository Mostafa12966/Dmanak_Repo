import PageHeader from "../components/PageHeader";
import DataTable from "../components/DataTable";

import { technicians } from "../data/mockData";

function Technicians() {
  const columns = [
    { key: "id", label: "#" },
    { key: "name", label: "Name" },
    { key: "phone", label: "Phone" },
    {
      key: "specialization",
      label: "Specialization"
    }
  ];

  return (
    <section className="content-card">
      <PageHeader title="Technicians" />

      <DataTable
        columns={columns}
        data={technicians}
      />
    </section>
  );
}

export default Technicians;