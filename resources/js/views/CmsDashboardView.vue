<template>
  <div class="cms-shell">
    <CmsHeader />

    <main class="cms-main">
      <!-- Page header -->
      <div class="cms-page-head">
        <div>
          <h1 class="cms-page-head__title">Novinky</h1>
          <p class="cms-page-head__meta">
            {{ summaryText }}
          </p>
        </div>

        <div class="cms-page-head__actions">
          <button
            type="button"
            class="cms-btn cms-btn--secondary"
            :disabled="isLoading"
            @click="loadArticles"
          >
            Obnovit
          </button>
          <button
            type="button"
            class="cms-btn cms-btn--primary"
            @click="openCreateModal"
          >
            Nový článek
          </button>
        </div>
      </div>

      <!-- Filter bar -->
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
              aria-label="Hledat články"
            />
          </div>

          <select v-model="sortBy" class="cms-select cms-select--auto" aria-label="Řazení článků">
            <option value="newest">Od nejnovějších</option>
            <option value="oldest">Od nejstarších</option>
            <option value="title">Podle abecedy (A–Z)</option>
          </select>
        </div>
      </div>

      <!-- Loading -->
      <div v-if="isLoading" class="cms-state-box">
        <div class="cms-spinner cms-spinner--lg"></div>
        <p class="cms-muted-text" style="margin: 0;">Načítám články...</p>
      </div>

      <!-- Error -->
      <div v-else-if="fetchError" class="cms-banner cms-banner--error">
        <span>{{ fetchError }}</span>
        <button type="button" class="cms-btn cms-btn--secondary cms-btn--sm" @click="loadArticles">
          Zkusit znovu
        </button>
      </div>

      <!-- Empty -->
      <div v-else-if="filteredArticles.length === 0" class="cms-state-box">
        <h2 class="cms-state-box__title">Žádné články</h2>
        <p class="cms-state-box__desc">
          {{
            searchQuery
              ? 'Hledanému výrazu neodpovídá žádná novinka.'
              : 'V databázi zatím nejsou žádné články.'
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
          @click="openCreateModal"
        >
          Vytvořit první článek
        </button>
      </div>

      <!-- Articles table -->
      <div v-else class="cms-panel">
        <div class="cms-table-scroll">
          <table class="cms-table">
            <thead>
              <tr>
                <th style="width: 130px;">Datum</th>
                <th>Článek</th>
                <th style="width: 130px;">Přílohy</th>
                <th style="width: 210px; text-align: right;">Akce</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="item in filteredArticles" :key="item.uid">
                <td>
                  <div class="cms-date">{{ formatDate(item.timestamp) }}</div>
                  <div class="cms-date__time">{{ formatTime(item.timestamp) }}</div>
                </td>

                <td>
                  <div class="cms-article-title">{{ item.title }}</div>
                  <div class="cms-article-subtitle">{{ item.subtitle }}</div>
                </td>

                <td>
                  <span
                    v-if="item.prilohy && item.prilohy.length > 0"
                    class="cms-tag"
                    :title="item.prilohy.join(', ')"
                  >
                    {{ pluralizeCs(item.prilohy.length, 'soubor', 'soubory', 'souborů') }}
                  </span>
                  <span v-else class="cms-muted-text">—</span>
                </td>

                <td style="text-align: right;">
                  <div class="cms-row-actions">
                    <button
                      type="button"
                      class="cms-btn cms-btn--ghost cms-btn--sm"
                      @click="openPreviewModal(item)"
                    >
                      Náhled
                    </button>
                    <button
                      type="button"
                      class="cms-btn cms-btn--secondary cms-btn--sm"
                      @click="openEditModal(item)"
                    >
                      Upravit
                    </button>
                    <button
                      type="button"
                      class="cms-btn cms-btn--danger-ghost cms-btn--sm"
                      @click="openDeleteConfirm(item)"
                    >
                      Smazat
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="cms-table-footer">
          <span>Zobrazeno {{ filteredArticles.length }} z {{ articles.length }}</span>
          <span v-if="latestDate">Poslední úprava: {{ latestDate }}</span>
        </div>
      </div>
    </main>

    <ArticleModal
      v-if="showArticleModal"
      :article="selectedArticle"
      :initial-tab="modalInitialTab"
      @close="showArticleModal = false"
      @saved="handleArticleSaved"
    />

    <ConfirmModal
      v-if="showDeleteModal"
      heading="Smazat článek"
      message="Opravdu chcete trvale odstranit tento článek?"
      :title="articleToDelete?.title"
      confirm-text="Smazat článek"
      :is-deleting="isDeleting"
      @confirm="executeDelete"
      @cancel="showDeleteModal = false"
    />
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { api } from '../services/api';
import { useToast } from '../composables/useToast';
import { formatDate, formatTime, parseUtcDate, pluralizeCs } from '../utils/format';
import CmsHeader from '../components/CmsHeader.vue';
import ArticleModal from '../components/ArticleModal.vue';
import ConfirmModal from '../components/ConfirmModal.vue';

const { showSuccess, showError } = useToast();

const articles = ref([]);
const isLoading = ref(true);
const fetchError = ref('');
const searchQuery = ref('');
const sortBy = ref('newest');

const showArticleModal = ref(false);
const selectedArticle = ref(null);
const modalInitialTab = ref('form');

const showDeleteModal = ref(false);
const articleToDelete = ref(null);
const isDeleting = ref(false);

const loadArticles = async () => {
  isLoading.value = true;
  fetchError.value = '';
  try {
    const data = await api.getNovinky();
    articles.value = Array.isArray(data) ? data : [];
  } catch (err) {
    fetchError.value = err.response?.data?.message || 'Nepodařilo se načíst články ze serveru.';
  } finally {
    isLoading.value = false;
  }
};

const withAttachmentsCount = computed(
  () => articles.value.filter((a) => Array.isArray(a.prilohy) && a.prilohy.length > 0).length
);

const latestDate = computed(() => {
  if (articles.value.length === 0) return '';
  const timestamps = articles.value
    .map((a) => parseUtcDate(a.timestamp))
    .filter(Boolean)
    .sort((a, b) => b - a);
  if (timestamps.length === 0) return '';
  return timestamps[0].toLocaleDateString('cs-CZ', {
    day: 'numeric',
    month: 'numeric',
    year: 'numeric',
  });
});

const summaryText = computed(() => {
  const total = pluralizeCs(articles.value.length, 'článek', 'články', 'článků');
  const attachments = `${withAttachmentsCount.value} s přílohou`;
  return `${total} · ${attachments}`;
});

const filteredArticles = computed(() => {
  let list = [...articles.value];

  if (searchQuery.value.trim()) {
    const q = searchQuery.value.trim().toLowerCase();
    list = list.filter(
      (a) =>
        a.title?.toLowerCase().includes(q) ||
        a.subtitle?.toLowerCase().includes(q) ||
        a.content?.toLowerCase().includes(q)
    );
  }

  if (sortBy.value === 'newest') {
    list.sort((a, b) => (parseUtcDate(b.timestamp)?.getTime() || 0) - (parseUtcDate(a.timestamp)?.getTime() || 0));
  } else if (sortBy.value === 'oldest') {
    list.sort((a, b) => (parseUtcDate(a.timestamp)?.getTime() || 0) - (parseUtcDate(b.timestamp)?.getTime() || 0));
  } else if (sortBy.value === 'title') {
    list.sort((a, b) => (a.title || '').localeCompare(b.title || '', 'cs'));
  }

  return list;
});

const openCreateModal = () => {
  selectedArticle.value = null;
  modalInitialTab.value = 'form';
  showArticleModal.value = true;
};

const openEditModal = (item) => {
  selectedArticle.value = item;
  modalInitialTab.value = 'form';
  showArticleModal.value = true;
};

const openPreviewModal = (item) => {
  selectedArticle.value = item;
  modalInitialTab.value = 'preview';
  showArticleModal.value = true;
};

const handleArticleSaved = async () => {
  const wasEditing = !!selectedArticle.value;
  showArticleModal.value = false;
  showSuccess(wasEditing ? 'Článek byl uložen.' : 'Nový článek byl publikován.');
  await loadArticles();
};

const openDeleteConfirm = (item) => {
  articleToDelete.value = item;
  showDeleteModal.value = true;
};

const executeDelete = async () => {
  if (!articleToDelete.value) return;
  isDeleting.value = true;
  try {
    await api.deleteNovinka(articleToDelete.value.uid);
    showSuccess('Článek byl smazán.');
    showDeleteModal.value = false;
    await loadArticles();
  } catch (err) {
    showError(err.response?.data?.message || 'Nepodařilo se smazat článek.');
  } finally {
    isDeleting.value = false;
  }
};

onMounted(loadArticles);
</script>
