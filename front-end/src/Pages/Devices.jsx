import PageHeader from "../components/PageHeader";
import DataTable from "../components/DataTable";

import { devices } from "../data/mockData";

function Devices() {
  const columns = [
    { key: "id", label: "#" },
    { key: "name", label: "Device Name" },
    { key: "brand", label: "Brand" },
    { key: "model", label: "Model" }
  ];

  return (
    <section className="content-card">
      <PageHeader title="Devices" />

      <DataTable
        columns={columns}
        data={devices}
      />
    </section>
  );
}

export default Devices;