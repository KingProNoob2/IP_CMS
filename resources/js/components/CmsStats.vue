<template>
  <div class="cms-stats-grid">
    <div class="cms-stat-card">
      <div>
        <div class="eyebrow" style="margin-bottom: 2px;">
          <span></span> Celkem článků
        </div>
        <div class="cms-stat-card__number">{{ totalArticles }}</div>
      </div>
      <div class="cms-stat-card__icon">📝</div>
    </div>

    <div class="cms-stat-card">
      <div>
        <div class="eyebrow" style="margin-bottom: 2px;">
          <span></span> S přílohami
        </div>
        <div class="cms-stat-card__number">{{ withAttachmentsCount }}</div>
      </div>
      <div class="cms-stat-card__icon">📎</div>
    </div>

    <div class="cms-stat-card">
      <div>
        <div class="eyebrow" style="margin-bottom: 2px;">
          <span></span> Poslední aktivita
        </div>
        <div style="font-weight: 700; font-size: 15px; color: var(--purple-deep); margin-top: 6px;">
          {{ latestDate || 'Žádné články' }}
        </div>
      </div>
      <div class="cms-stat-card__icon">⏱️</div>
    </div>

    <div class="cms-stat-card">
      <div>
        <div class="eyebrow" style="margin-bottom: 2px;">
          <span></span> API Stav
        </div>
        <div style="display: flex; align-items: center; gap: 8px; margin-top: 6px;">
          <span class="status-dot"></span>
          <span style="font-weight: 700; font-size: 14px; color: #0e6245;">Online / Připojeno</span>
        </div>
      </div>
      <div class="cms-stat-card__icon">⚡</div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  articles: {
    type: Array,
    default: () => [],
  },
});

const totalArticles = computed(() => props.articles.length);

const withAttachmentsCount = computed(() => {
  return props.articles.filter((a) => a.prilohy && a.prilohy.length > 0).length;
});

const latestDate = computed(() => {
  if (!props.articles || props.articles.length === 0) return null;
  const sorted = [...props.articles].sort((a, b) => new Date(b.timestamp) - new Date(a.timestamp));
  const latest = sorted[0];
  if (!latest?.timestamp) return null;
  const d = new Date(latest.timestamp);
  return d.toLocaleDateString('cs-CZ', {
    day: 'numeric',
    month: 'numeric',
    year: 'numeric',
  });
});
</script>
