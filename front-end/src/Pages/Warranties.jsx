import DataTable from "../components/DataTable";
import PageHeader from "../components/PageHeader";
import StatusBadge from "../components/StatusBadge";

import { warranties } from "../data/mockData";

function Warranties() {
  const columns = [
    { key: "id", label: "#" },
    { key: "device", label: "Device" },
    { key: "until", label: "Warranty Until" },
    {
      key: "status",
      label: "Status",
      render: (value) => <StatusBadge status={value} />
    }
  ];

  return (
    <section className="content-card">
      <PageHeader title="Warranties" />

      <DataTable
        columns={columns}
        data={warranties}
      />
    </section>
  );
}

export default Warranties;