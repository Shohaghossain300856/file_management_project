// composables/useToast.js
import Swal from 'sweetalert2';

const applyToastStyle = (toastEl, isError = false) => {
  toastEl.style.background = isError
    ? 'rgba(60, 20, 20, 0.92)'
    : 'rgba(32, 33, 36, 0.92)';
  toastEl.style.boxShadow = 'none';
  toastEl.style.border = 'none';
  toastEl.style.outline = 'none';
  toastEl.style.padding = '4px 16px';
  toastEl.style.fontSize = '16px';
  toastEl.style.borderRadius = '10px';
  toastEl.style.position = 'relative';

  const titleEl = toastEl.querySelector('.swal2-title');
  if (titleEl) {
    titleEl.style.fontSize = '15px';
    titleEl.style.color = '#ffffff';
  }

  const containerEl = toastEl.closest('.swal2-container');
  if (containerEl) {
    containerEl.style.background = 'transparent';
    containerEl.style.boxShadow = 'none';
  }

  const closeBtn = document.createElement('span');
  closeBtn.innerHTML = '&times;';
  closeBtn.style.position = 'absolute';
  closeBtn.style.top = '6px';
  closeBtn.style.right = '10px';
  closeBtn.style.cursor = 'pointer';
  closeBtn.style.fontSize = '20px';
  closeBtn.style.lineHeight = '1';
  closeBtn.style.color = '#cccccc';
  closeBtn.onclick = () => Swal.close();

  toastEl.appendChild(closeBtn);
};

const fireToast = (icon, title, isError = false) => {
  Swal.fire({
    icon,
    title,
    toast: true,
    position: 'bottom-start',
    showConfirmButton: false,
    timer: 3000,
    width: '350px',
    customClass: { popup: 'my-custom-toast' },
    didOpen: (toastEl) => applyToastStyle(toastEl, isError)
  });
};

// ===== নতুন: Loading toast =====
const showLoadingToast = (message = 'Writing...') => {
  Swal.fire({
    title: message,
    toast: true,
    position: 'bottom-start',
    showConfirmButton: false,
    allowOutsideClick: true,
    width: '350px',
    customClass: { popup: 'my-custom-toast' },
    didOpen: (toastEl) => {
      applyToastStyle(toastEl, false);

      // ডিফল্ট আইকন হাইড করে spinner বসানো
      const iconEl = toastEl.querySelector('.swal2-icon');
      if (iconEl) iconEl.style.display = 'none';

      const spinner = document.createElement('div');
      spinner.className = 'my-toast-spinner';
      toastEl.querySelector('.swal2-html-container')?.before(spinner)
        || toastEl.prepend(spinner);
    }
  });
  return Swal.getPopup(); // রেফারেন্স দরকার হলে ব্যবহার করতে পারবেন
};

const hideLoadingToast = () => {
  Swal.close();
};

export function useToast() {
  const showSuccess = (message) => fireToast('success', message, false);
  const showError = (message) => fireToast('error', message, true);
  const showLoading = (message) => showLoadingToast(message);
  const hideLoading = () => hideLoadingToast();

  return { showSuccess, showError, showLoading, hideLoading };
}