function PageHeader({ title, buttonText, onButtonClick }) {
  return (
    <div className="page-header">
      <h2>{title}</h2>

      {buttonText && (
        <button
          type="button"
          className="primary-button"
          onClick={onButtonClick}
        >
          + {buttonText}
        </button>
      )}
    </div>
  );
}

export default PageHeader;