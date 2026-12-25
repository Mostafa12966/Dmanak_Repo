export function getApiError(error) {
  if (!error) return "";
  const status = error.response?.status;
  const data = error.response?.data;

  if (!error.response) {
    if (error.code === "ECONNABORTED") return "The request timed out. Please try again.";
    return "Unable to connect to the server. Please try again later.";
  }

  if (status === 400) return data?.message || "The request could not be completed.";
  if (status === 401) return data?.message || "Please log in again.";
  if (status === 403) return data?.message || "You are not authorized to perform this action.";
  if (status === 404) return data?.message || "The requested resource was not found.";
  if (status === 409) return data?.message || "This record conflicts with existing data.";
  if (status === 422) {
    const firstError = getApiFieldErrors(error)[Object.keys(getApiFieldErrors(error))[0]]?.[0];
    return firstError || data?.message || "Please correct the highlighted fields.";
  }
  if (status === 429) return data?.message || "Too many attempts. Please try again later.";
  if (status >= 500) return "The server is unavailable. Please try again later.";

  return data?.message || "An unexpected error occurred.";
}

export function getApiFieldErrors(error) {
  const errors = error?.response?.data?.errors;
  if (!errors || typeof errors !== "object") return {};

  return Object.fromEntries(
    Object.entries(errors).map(([field, messages]) => [
      field,
      Array.isArray(messages) ? messages : [String(messages)],
    ])
  );
}

export default function ErrorMessage({ error }) {
  if (!error) return null;
  return <div className="error-state" role="alert">{error}</div>;
}
