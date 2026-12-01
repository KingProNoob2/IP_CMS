<template>
  <div class="cms-modal-backdrop" @click.self="$emit('cancel')">
    <div class="cms-modal cms-modal--sm" role="dialog" aria-modal="true" :aria-label="heading">
      <div class="cms-modal__header">
        <h3 class="cms-modal__title">{{ heading }}</h3>
        <button
          type="button"
          class="cms-modal__close"
          aria-label="Zavřít"
          @click="$emit('cancel')"
        >
          <svg class="cms-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="18" y1="6" x2="6" y2="18" />
            <line x1="6" y1="6" x2="18" y2="18" />
          </svg>
        </button>
      </div>

      <div class="cms-modal__body">
        <p style="margin: 0 0 10px; font-size: 14px; color: var(--ink);">
          {{ message }}
        </p>
        <div v-if="title" class="cms-banner cms-banner--error" style="margin-bottom: 10px;">
          <strong>{{ title }}</strong>
        </div>
        <p class="cms-muted-text" style="margin: 0;">
          Tuto akci nelze vrátit zpět.
        </p>
      </div>

      <div class="cms-modal__footer">
        <button type="button" class="cms-btn cms-btn--secondary" @click="$emit('cancel')">
          Zrušit
        </button>
        <button
          type="button"
          class="cms-btn cms-btn--danger"
          :disabled="isDeleting"
          @click="$emit('confirm')"
        >
          <span v-if="isDeleting" class="cms-spinner"></span>
          <span>{{ confirmText }}</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, onUnmounted } from 'vue';

defineProps({
  heading: {
    type: String,
    default: 'Potvrdit smazání',
  },
  message: {
    type: String,
    default: 'Opravdu chcete trvale odstranit tuto položku?',
  },
  title: {
    type: String,
    default: '',
  },
  confirmText: {
    type: String,
    default: 'Smazat',
  },
  isDeleting: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(['confirm', 'cancel']);

const onKeydown = (e) => {
  if (e.key === 'Escape') emit('cancel');
};

onMounted(() => window.addEventListener('keydown', onKeydown));
onUnmounted(() => window.removeEventListener('keydown', onKeydown));
</script>
