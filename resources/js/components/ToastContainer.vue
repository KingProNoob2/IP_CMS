<template>
  <div class="cms-toast-stack" aria-live="polite">
    <div
      v-for="toast in toasts"
      :key="toast.id"
      class="cms-toast"
      :class="`cms-toast--${toast.type}`"
    >
      <span class="cms-toast__text">{{ toast.message }}</span>
      <button
        type="button"
        class="cms-modal__close"
        aria-label="Zavřít oznámení"
        @click="remove(toast.id)"
      >
        <svg class="cms-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <line x1="18" y1="6" x2="6" y2="18" />
          <line x1="6" y1="6" x2="18" y2="18" />
        </svg>
      </button>
    </div>
  </div>
</template>

<script setup>
import { useToast } from '../composables/useToast';

const { toasts, remove } = useToast();
</script>
