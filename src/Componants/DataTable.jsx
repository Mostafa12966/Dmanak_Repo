function DataTable({ columns, data, renderActions }) {
  return (
    <div className="table-wrapper">
      <table className="data-table">
        <thead>
          <tr>
            {columns.map((column) => (
              <th key={column.key}>
                {column.label}
              </th>
            ))}

            {renderActions && <th>Actions</th>}
          </tr>
        </thead>

        <tbody>
          {data.map((row) => (
            <tr key={row.id}>
              {columns.map((column) => (
                <td key={column.key}>
                  {column.render
                    ? column.render(row[column.key], row)
                    : row[column.key]}
                </td>
              ))}

              {renderActions && (
                <td>{renderActions(row)}</td>
              )}
            </tr>
          ))}
        </tbody>
      </table>

      {data.length === 0 && (
        <p className="empty-state">No records found.</p>
      )}
    </div>
  );
}

export default DataTable;