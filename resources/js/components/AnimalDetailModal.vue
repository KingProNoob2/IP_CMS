<template>
  <div class="cms-modal-backdrop" @click.self="$emit('close')">
    <div class="cms-modal" role="dialog" aria-modal="true" :aria-label="animal.title">
      <div class="cms-modal__header">
        <h2 class="cms-modal__title">{{ animal.title }}</h2>
        <button
          type="button"
          class="cms-modal__close"
          aria-label="Zavřít"
          @click="$emit('close')"
        >
          <svg class="cms-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="18" y1="6" x2="6" y2="18" />
            <line x1="6" y1="6" x2="18" y2="18" />
          </svg>
        </button>
      </div>

      <div class="cms-modal__body">
        <!-- Photo Gallery -->
        <div v-if="images.length > 0" style="margin-bottom: 18px;">
          <img
            :src="api.resolveAttachmentUrl(images[selectedIndex])"
            :alt="animal.title"
            class="cms-gallery__main"
          />

          <div v-if="images.length > 1" class="cms-gallery__thumbs">
            <button
              v-for="(img, idx) in images"
              :key="img"
              type="button"
              class="cms-gallery__thumb"
              :class="{ 'cms-gallery__thumb--active': idx === selectedIndex }"
              @click="selectedIndex = idx"
            >
              <img :src="api.resolveAttachmentUrl(img)" :alt="`${animal.title} (${idx + 1})`" />
            </button>
          </div>
        </div>

        <div class="cms-muted-text" style="margin-bottom: 12px;">
          <span v-if="animal.capture_date">
            Datum odchytu: <strong>{{ formatDateOnly(animal.capture_date) }}</strong>
          </span>
          <span v-if="animal.capture_date && animal.scraped_at"> · </span>
          <span v-if="animal.scraped_at">
            Staženo: {{ formatDate(animal.scraped_at) }} {{ formatTime(animal.scraped_at) }}
          </span>
        </div>

        <div v-if="animal.content" class="cms-preview__content">
          {{ animal.content }}
        </div>
      </div>

      <div class="cms-modal__footer">
        <a
          v-if="animal.source_url"
          :href="animal.source_url"
          target="_blank"
          rel="noopener noreferrer"
          class="cms-btn cms-btn--secondary"
        >
          Otevřít na frydekmistek.cz
        </a>
        <button type="button" class="cms-btn cms-btn--primary" @click="$emit('close')">
          Zavřít
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { api } from '../services/api';
import { formatDate, formatDateOnly, formatTime } from '../utils/format';

const props = defineProps({
  animal: {
    type: Object,
    required: true,
  },
});

const emit = defineEmits(['close']);

const selectedIndex = ref(0);
const images = computed(() => (Array.isArray(props.animal.images) ? props.animal.images : []));

watch(
  () => props.animal,
  () => {
    selectedIndex.value = 0;
  }
);

const onKeydown = (e) => {
  if (e.key === 'Escape') emit('close');
};

onMounted(() => window.addEventListener('keydown', onKeydown));
onUnmounted(() => window.removeEventListener('keydown', onKeydown));
</script>
