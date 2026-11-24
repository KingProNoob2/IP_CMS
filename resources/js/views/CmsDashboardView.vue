<template>
  <div class="cms-app">
    <!-- Horní lišta CMS -->
    <CmsHeader />

    <main class="cms-main">
      <!-- Statistické karty -->
      <CmsStats :articles="articles" />

      <!-- Hlavní nástrojová lišta -->
      <div class="cms-toolbar">
        <div class="cms-toolbar__left">
          <input 
            v-model="searchQuery" 
            type="text" 
            class="cms-search-input" 
            placeholder="Filtrovat články dle názvu či textu..." 
          />

          <select 
            v-model="sortBy" 
            class="form-input" 
            style="width: auto; padding: 9px 14px; border-radius: var(--radius-pill); font-size: 13px;"
          >
            <option value="newest">📅 Od nejnovějších</option>
            <option value="oldest">📅 Od nejstarších</option>
            <option value="title">🔤 Dle abecedy</option>
          </select>
        </div>

        <div style="display: flex; gap: 10px; align-items: center;">
          <button 
            type="button" 
            class="button button-outline" 
            style="padding: 9px 16px;" 
            :disabled="isLoading"
            title="Znovu načíst z databáze"
            @click="loadArticles"
          >
            🔄 Obnovit
          </button>
          
          <button 
            type="button" 
            class="button button-primary"
            @click="openCreateModal"
          >
            ➕ Nový článek
          </button>
        </div>
      </div>

      <!-- Načítání tabulky -->
      <div v-if="isLoading" class="loading-container panel-box" style="padding: 60px;">
        <div class="spinner" style="width: 32px; height: 32px;"></div>
        <p style="margin: 0;">Načítám články z API databáze...</p>
      </div>

      <!-- Chybová hláška -->
      <div v-else-if="fetchError" class="alert alert--error panel-box" style="margin-bottom: 20px;">
        <span>⚠️ {{ fetchError }}</span>
        <button class="button button-outline" style="padding: 6px 14px; font-size: 11px;" @click="loadArticles">
          Zkusit znovu
        </button>
      </div>

      <!-- Prázdný stav -->
      <div v-else-if="filteredArticles.length === 0" class="panel-box" style="text-align: center; padding: 60px 20px;">
        <div style="font-size: 40px; margin-bottom: 12px;">📭</div>
        <h3 style="margin-bottom: 6px;">Žádné články nenalezeny</h3>
        <p style="color: var(--muted); margin-bottom: 20px; font-size: 14px;">
          {{ searchQuery ? 'Zadanému hledanému výrazu neodpovídá žádný článek.' : 'Zatím jste nevytvořili žádné články.' }}
        </p>
        <button v-if="searchQuery" class="button button-outline" @click="searchQuery = ''">
          Zrušit filtr
        </button>
        <button v-else class="button button-primary" @click="openCreateModal">
          ➕ Vytvořit první článek
        </button>
      </div>

      <!-- Moderní tabulka s články -->
      <div v-else class="cms-table-container">
        <div style="overflow-x: auto;">
          <table class="cms-table">
            <thead>
              <tr>
                <th style="width: 140px;">Datum</th>
                <th>Název a anotace</th>
                <th style="width: 130px;">Přílohy</th>
                <th style="width: 220px; text-align: right;">Akce</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="item in filteredArticles" :key="item.uid">
                <!-- Datum -->
                <td style="white-space: nowrap; font-size: 13px; color: var(--muted);">
                  <strong>{{ formatDate(item.timestamp) }}</strong>
                  <div style="font-size: 11px; opacity: 0.8;">{{ formatTime(item.timestamp) }}</div>
                </td>

                <!-- Název a podnadpis -->
                <td>
                  <div style="font-weight: 800; font-size: 15px; color: var(--purple-deep); margin-bottom: 3px;">
                    {{ item.title }}
                  </div>
                  <div style="color: var(--muted); font-size: 13px; max-width: 520px; line-height: 1.4;">
                    {{ item.subtitle }}
                  </div>
                </td>

                <!-- Přílohy -->
                <td>
                  <span v-if="item.prilohy && item.prilohy.length > 0" class="pill" :title="item.prilohy.join(', ')">
                    📎 {{ item.prilohy.length }} {{ item.prilohy.length === 1 ? 'soubor' : 'soubory' }}
                  </span>
                  <span v-else style="color: #bbb; font-size: 12px; font-style: italic;">
                    žádné
                  </span>
                </td>

                <!-- Tlačítka akcí -->
                <td style="text-align: right; white-space: nowrap;">
                  <button 
                    type="button" 
                    class="cms-btn-icon cms-btn-edit" 
                    title="Otevřít živý náhled"
                    @click="openPreviewModal(item)"
                  >
                    👁️ Náhled
                  </button>
                  <button 
                    type="button" 
                    class="cms-btn-icon cms-btn-edit" 
                    style="margin-left: 6px;"
                    title="Upravit článek"
                    @click="openEditModal(item)"
                  >
                    ✏️ Upravit
                  </button>
                  <button 
                    type="button" 
                    class="cms-btn-icon cms-btn-delete" 
                    style="margin-left: 6px;"
                    title="Smazat článek"
                    @click="openDeleteConfirm(item)"
                  >
                    🗑️ Smazat
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div style="padding: 12px 20px; background: var(--lavender); border-top: 1px solid var(--line); display: flex; justify-content: space-between; align-items: center; font-size: 12px; color: var(--muted);">
          <span>Zobrazeno článků: <strong>{{ filteredArticles.length }}</strong> z {{ articles.length }}</span>
          <span>Redakční systém IP_CMS</span>
        </div>
      </div>
    </main>

    <!-- Modální okno pro tvorbu / úpravu / náhled -->
    <ArticleModal 
      v-if="showArticleModal" 
      :article="selectedArticle"
      @close="showArticleModal = false"
      @saved="handleArticleSaved"
    />

    <!-- Potvrzovací modální okno pro smazání -->
    <ConfirmModal 
      v-if="showDeleteModal"
      :title="articleToDelete?.title"
      :is-deleting="isDeleting"
      @confirm="executeDelete"
      @cancel="showDeleteModal = false"
    />

    <!-- Toast notifikace -->
    <ToastContainer />
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { api } from '../services/api';
import { useToast } from '../composables/useToast';
import CmsHeader from '../components/CmsHeader.vue';
import CmsStats from '../components/CmsStats.vue';
import ArticleModal from '../components/ArticleModal.vue';
import ConfirmModal from '../components/ConfirmModal.vue';
import ToastContainer from '../components/ToastContainer.vue';

const { showSuccess, showError } = useToast();

const articles = ref([]);
const isLoading = ref(true);
const fetchError = ref('');
const searchQuery = ref('');
const sortBy = ref('newest');

// Article modal state
const showArticleModal = ref(false);
const selectedArticle = ref(null);

// Delete modal state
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
    fetchError.value = err.response?.data?.message || 'Chyba při komunikaci s API serverem.';
  } finally {
    isLoading.value = false;
  }
};

const filteredArticles = computed(() => {
  let list = [...articles.value];

  // Filtrování
  if (searchQuery.value.trim()) {
    const q = searchQuery.value.toLowerCase();
    list = list.filter((a) => (
      a.title?.toLowerCase().includes(q) ||
      a.subtitle?.toLowerCase().includes(q) ||
      a.content?.toLowerCase().includes(q)
    ));
  }

  // Řazení
  if (sortBy.value === 'newest') {
    list.sort((a, b) => new Date(b.timestamp) - new Date(a.timestamp));
  } else if (sortBy.value === 'oldest') {
    list.sort((a, b) => new Date(a.timestamp) - new Date(b.timestamp));
  } else if (sortBy.value === 'title') {
    list.sort((a, b) => (a.title || '').localeCompare(b.title || '', 'cs'));
  }

  return list;
});

const openCreateModal = () => {
  selectedArticle.value = null;
  showArticleModal.value = true;
};

const openEditModal = (item) => {
  selectedArticle.value = item;
  showArticleModal.value = true;
};

const openPreviewModal = (item) => {
  selectedArticle.value = item;
  showArticleModal.value = true;
};

const handleArticleSaved = async () => {
  showArticleModal.value = false;
  showSuccess(selectedArticle.value ? 'Článek byl úspěšně aktualizován!' : 'Nový článek byl publikován!');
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
    showSuccess(`Článek "${articleToDelete.value.title}" byl trvale smazán.`);
    showDeleteModal.value = false;
    await loadArticles();
  } catch (err) {
    showError(err.response?.data?.message || 'Chyba při mazání článku.');
  } finally {
    isDeleting.value = false;
  }
};

const formatDate = (dateStr) => {
  if (!dateStr) return '';
  const d = new Date(dateStr);
  return d.toLocaleDateString('cs-CZ', {
    day: 'numeric',
    month: 'numeric',
    year: 'numeric',
  });
};

const formatTime = (dateStr) => {
  if (!dateStr) return '';
  const d = new Date(dateStr);
  return d.toLocaleTimeString('cs-CZ', {
    hour: '2-digit',
    minute: '2-digit',
  });
};

onMounted(() => {
  loadArticles();
});
</script>
