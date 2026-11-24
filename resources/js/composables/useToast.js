import { ref } from 'vue';

const toasts = ref([]);
let toastId = 0;

export function useToast() {
  const show = (message, type = 'info', duration = 4000) => {
    const id = ++toastId;
    toasts.value.push({ id, message, type });

    if (duration > 0) {
      setTimeout(() => {
        remove(id);
      }, duration);
    }
  };

  const showSuccess = (message) => show(message, 'success');
  const showError = (message) => show(message, 'error', 6000);

  const remove = (id) => {
    const idx = toasts.value.findIndex((t) => t.id === id);
    if (idx !== -1) {
      toasts.value.splice(idx, 1);
    }
  };

  return {
    toasts,
    show,
    showSuccess,
    showError,
    remove,
  };
}
