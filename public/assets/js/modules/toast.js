export function showToast(message, type = 'success', duration = 3400) {
  const container = document.getElementById('toastContainer');
  if (!container) return;

  const toast = document.createElement('div');
  toast.className = `toast toast--${type}`;
  toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
  toast.textContent = message;

  container.appendChild(toast);
  window.setTimeout(() => {
    toast.remove();
  }, duration);
}
