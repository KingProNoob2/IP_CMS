<template>
  <div class="cms-shell">
    <CmsHeader />

    <main class="cms-main">
      <!-- Page header -->
      <div class="cms-page-head">
        <div>
          <h1 class="cms-page-head__title">Odchycené kočky</h1>
          <p class="cms-page-head__meta">
            {{ pluralizeCs(animals.length, 'záznam', 'záznamy', 'záznamů') }} · zdroj: frydekmistek.cz (pouze pro čtení)
          </p>
        </div>

        <div class="cms-page-head__actions">
          <select
            v-model.number="scrapePages"
            class="cms-select cms-select--auto"
            aria-label="Počet stránek ke stažení"
            :disabled="isScraping"
          >
            <option :value="1">1 stránka (nejnovější)</option>
            <option :value="2">2 stránky</option>
            <option :value="5">5 stránek</option>
            <option :value="10">10 stránek</option>
          </select>

          <button
            type="button"
            class="cms-btn cms-btn--primary"
            :disabled="isScraping"
            @click="triggerScrape"
          >
            <span v-if="isScraping" class="cms-spinner"></span>
            <span>{{ isScraping ? 'Stahuji...' : 'Stáhnout z webu' }}</span>
          </button>
        </div>
      </div>

      <!-- Search bar -->
      <div class="cms-toolbar">
        <div class="cms-toolbar__group">
          <div class="cms-search">
            <svg class="cms-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="11" cy="11" r="8" />
              <line x1="21" y1="21" x2="16.65" y2="16.65" />
            </svg>
            <input
              v-model="searchQuery"
              type="search"
              class="cms-input"
              aria-label="Hledat odchycené kočky"
            />
          </div>

          <button
            type="button"
            class="cms-btn cms-btn--secondary"
            :disabled="isLoading"
            @click="loadAnimals"
          >
            Obnovit
          </button>
        </div>
      </div>

      <!-- Last scrape summary -->
      <div v-if="lastScrapeSummary" class="cms-banner">
        <span>
          Staženo z {{ lastScrapeSummary.pages_scraped }} str.:
          {{ lastScrapeSummary.created }} nových,
          {{ lastScrapeSummary.updated }} aktualizovaných,
          {{ lastScrapeSummary.images_downloaded }} nových fotek.
        </span>
        <button
          type="button"
          class="cms-btn cms-btn--ghost cms-btn--sm"
          @click="lastScrapeSummary = null"
        >
          Skrýt
        </button>
      </div>

      <!-- Loading -->
      <div v-if="isLoading" class="cms-state-box">
        <div class="cms-spinner cms-spinner--lg"></div>
        <p class="cms-muted-text" style="margin: 0;">Načítám odchycené kočky...</p>
      </div>

      <!-- Error -->
      <div v-else-if="fetchError" class="cms-banner cms-banner--error">
        <span>{{ fetchError }}</span>
        <button type="button" class="cms-btn cms-btn--secondary cms-btn--sm" @click="loadAnimals">
          Zkusit znovu
        </button>
      </div>

      <!-- Empty -->
      <div v-else-if="filteredAnimals.length === 0" class="cms-state-box">
        <h2 class="cms-state-box__title">Žádné záznamy</h2>
        <p class="cms-state-box__desc">
          {{
            searchQuery
              ? 'Hledanému výrazu neodpovídá žádný záznam.'
              : 'Zatím nebyly staženy žádné záznamy z webu Městské policie Frýdek-Místek.'
          }}
        </p>
        <button
          v-if="searchQuery"
          type="button"
          class="cms-btn cms-btn--secondary"
          @click="searchQuery = ''"
        >
          Vymazat filtr
        </button>
        <button
          v-else
          type="button"
          class="cms-btn cms-btn--primary"
          :disabled="isScraping"
          @click="triggerScrape"
        >
          Stáhnout první stránku
        </button>
      </div>

      <!-- Cards grid -->
      <div v-else class="cms-animal-grid">
        <article v-for="animal in filteredAnimals" :key="animal.uid" class="cms-animal-card">
          <div
            v-if="animal.images && animal.images.length > 0"
            class="cms-animal-card__media"
            @click="selectedAnimal = animal"
          >
            <img
              :src="api.resolveAttachmentUrl(animal.images[0])"
              :alt="animal.title"
              loading="lazy"
            />
            <span v-if="animal.images.length > 1" class="cms-animal-card__count">
              {{ pluralizeCs(animal.images.length, 'fotka', 'fotky', 'fotek') }}
            </span>
          </div>

          <div class="cms-animal-card__body">
            <div v-if="animal.capture_date" class="cms-animal-card__date">
              Odchyt {{ formatDateOnly(animal.capture_date) }}
            </div>

            <h2 class="cms-animal-card__title" @click="selectedAnimal = animal">
              {{ animal.title }}
            </h2>

            <p v-if="animal.content" class="cms-animal-card__text">
              {{ animal.content }}
            </p>

            <div class="cms-animal-card__foot">
              <button
                type="button"
                class="cms-btn cms-btn--secondary cms-btn--sm"
                @click="selectedAnimal = animal"
              >
                Detail
              </button>

              <a
                v-if="animal.source_url"
                :href="animal.source_url"
                target="_blank"
                rel="noopener noreferrer"
                class="cms-btn cms-btn--ghost cms-btn--sm"
              >
                Zdroj
              </a>
            </div>
          </div>
        </article>
      </div>
    </main>

    <AnimalDetailModal
      v-if="selectedAnimal"
      :animal="selectedAnimal"
      @close="selectedAnimal = null"
    />
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { api } from '../services/api';
import { useToast } from '../composables/useToast';
import { formatDateOnly, pluralizeCs } from '../utils/format';
import CmsHeader from '../components/CmsHeader.vue';
import AnimalDetailModal from '../components/AnimalDetailModal.vue';

const { showSuccess, showError } = useToast();

const animals = ref([]);
const isLoading = ref(true);
const isScraping = ref(false);
const fetchError = ref('');
const searchQuery = ref('');
const scrapePages = ref(1);
const lastScrapeSummary = ref(null);
const selectedAnimal = ref(null);

const loadAnimals = async () => {
  isLoading.value = true;
  fetchError.value = '';
  try {
    const data = await api.getAnimals();
    animals.value = Array.isArray(data) ? data : [];
  } catch (err) {
    fetchError.value = err.response?.data?.message || 'Nepodařilo se načíst záznamy zvířat.';
  } finally {
    isLoading.value = false;
  }
};

const filteredAnimals = computed(() => {
  if (!searchQuery.value.trim()) return animals.value;
  const q = searchQuery.value.trim().toLowerCase();
  return animals.value.filter(
    (item) =>
      item.title?.toLowerCase().includes(q) ||
      item.content?.toLowerCase().includes(q)
  );
});

const triggerScrape = async () => {
  isScraping.value = true;
  fetchError.value = '';
  try {
    const summary = await api.scrapeAnimals({
      pages: scrapePages.value,
      downloadImages: true,
    });
    lastScrapeSummary.value = summary;
    showSuccess(
      `Aktualizováno: ${summary.created} nových, ${summary.updated} upravených záznamů.`
    );
    await loadAnimals();
  } catch (err) {
    showError(
      err.response?.data?.message || 'Stahování z webu frydekmistek.cz selhalo.'
    );
  } finally {
    isScraping.value = false;
  }
};

onMounted(loadAnimals);
</script>
