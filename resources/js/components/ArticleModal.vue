<template>
  <div class="cms-modal-backdrop" @click.self="$emit('close')">
    <div class="cms-modal" role="dialog" aria-modal="true" :aria-label="modalTitle">
      <div class="cms-modal__header">
        <div class="cms-modal__header-left">
          <h2 class="cms-modal__title">{{ modalTitle }}</h2>

          <div class="cms-tabs" role="tablist">
            <button
              type="button"
              role="tab"
              :aria-selected="activeTab === 'form'"
              class="cms-tabs__btn"
              :class="{ 'cms-tabs__btn--active': activeTab === 'form' }"
              @click="activeTab = 'form'"
            >
              Úprava
            </button>
            <button
              type="button"
              role="tab"
              :aria-selected="activeTab === 'preview'"
              class="cms-tabs__btn"
              :class="{ 'cms-tabs__btn--active': activeTab === 'preview' }"
              @click="activeTab = 'preview'"
            >
              Náhled
            </button>
          </div>
        </div>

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
        <div v-if="errorMessage" class="cms-banner cms-banner--error">
          <span>{{ errorMessage }}</span>
        </div>

        <!-- Tab 1: Form -->
        <form v-show="activeTab === 'form'" id="article-editor-form" @submit.prevent="handleSubmit">
          <div class="cms-field">
            <label for="article-title" class="cms-field__label">Název *</label>
            <input
              id="article-title"
              v-model="form.title"
              type="text"
              class="cms-input"
              maxlength="255"
              required
            />
          </div>

          <div class="cms-field">
            <label for="article-subtitle" class="cms-field__label">Perex *</label>
            <input
              id="article-subtitle"
              v-model="form.subtitle"
              type="text"
              class="cms-input"
              maxlength="255"
              required
            />
          </div>

          <div class="cms-field">
            <label for="article-content" class="cms-field__label">Text článku *</label>
            <textarea
              id="article-content"
              v-model="form.content"
              rows="8"
              class="cms-textarea"
              required
            ></textarea>
          </div>

          <div class="cms-field">
            <label for="article-attachment-url" class="cms-field__label">Přílohy</label>

            <div class="cms-upload-row">
              <input
                ref="fileInputRef"
                type="file"
                style="display: none"
                accept="image/png,image/jpeg,image/webp,application/pdf,text/plain"
                @change="handleFileUpload"
              />

              <button
                type="button"
                class="cms-btn cms-btn--secondary"
                :disabled="isUploading"
                @click="fileInputRef?.click()"
              >
                <span v-if="isUploading" class="cms-spinner"></span>
                <span>{{ isUploading ? 'Nahrávám...' : 'Nahrát soubor' }}</span>
              </button>

              <div class="cms-url-group">
                <input
                  id="article-attachment-url"
                  v-model="customUrlInput"
                  type="text"
                  class="cms-input"
                  aria-label="URL přílohy"
                  @keydown.enter.prevent="addCustomUrl"
                />
                <button
                  type="button"
                  class="cms-btn cms-btn--secondary"
                  @click="addCustomUrl"
                >
                  Přidat URL
                </button>
              </div>
            </div>

            <div v-if="form.prilohy.length > 0" class="cms-attachment-list">
              <div
                v-for="(url, idx) in form.prilohy"
                :key="`${url}-${idx}`"
                class="cms-attachment-item"
              >
                <span class="cms-attachment-item__name" :title="url">
                  {{ getFilename(url) }}
                </span>
                <div class="cms-attachment-item__actions">
                  <a
                    :href="api.resolveAttachmentUrl(url)"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="cms-btn cms-btn--ghost cms-btn--sm"
                  >
                    Otevřít
                  </a>
                  <button
                    type="button"
                    class="cms-btn cms-btn--danger-ghost cms-btn--sm"
                    @click="removeAttachment(idx)"
                  >
                    Odebrat
                  </button>
                </div>
              </div>
            </div>
            <p v-else class="cms-field__hint" style="margin: 0;">
              Povolené formáty: JPG, PNG, WebP, PDF, TXT (max. 5 MB).
            </p>
          </div>
        </form>

        <!-- Tab 2: Live Preview -->
        <div v-show="activeTab === 'preview'" class="cms-preview">
          <h3 v-if="form.title" class="cms-preview__title">
            {{ form.title }}
          </h3>
          <p v-if="form.subtitle" class="cms-preview__subtitle">
            {{ form.subtitle }}
          </p>
          <div v-if="form.content" class="cms-preview__content">
            {{ form.content }}
          </div>

          <div v-if="form.prilohy.length > 0" class="cms-preview__files">
            <strong>Přílohy ({{ form.prilohy.length }}):</strong>
            <div class="cms-attachment-list" style="margin-top: 8px;">
              <a
                v-for="(p, i) in form.prilohy"
                :key="i"
                :href="api.resolveAttachmentUrl(p)"
                target="_blank"
                rel="noopener noreferrer"
                class="cms-attachment-item"
              >
                <span class="cms-attachment-item__name">{{ getFilename(p) }}</span>
                <span class="cms-muted-text">Otevřít</span>
              </a>
            </div>
          </div>
        </div>
      </div>

      <div class="cms-modal__footer">
        <button type="button" class="cms-btn cms-btn--secondary" @click="$emit('close')">
          Zavřít
        </button>
        <button
          v-if="activeTab === 'form'"
          type="submit"
          form="article-editor-form"
          class="cms-btn cms-btn--primary"
          :disabled="isSaving"
        >
          <span v-if="isSaving" class="cms-spinner"></span>
          <span>{{ isEditing ? 'Uložit změny' : 'Publikovat článek' }}</span>
        </button>
        <button
          v-else
          type="button"
          class="cms-btn cms-btn--primary"
          @click="activeTab = 'form'"
        >
          Přejít k úpravě
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
import { api } from '../services/api';

const props = defineProps({
  article: {
    type: Object,
    default: null,
  },
  initialTab: {
    type: String,
    default: 'form',
  },
});

const emit = defineEmits(['close', 'saved']);

const activeTab = ref(props.initialTab === 'preview' ? 'preview' : 'form');
const isEditing = ref(false);
const isSaving = ref(false);
const isUploading = ref(false);
const errorMessage = ref('');
const customUrlInput = ref('');
const fileInputRef = ref(null);

const form = reactive({
  title: '',
  subtitle: '',
  content: '',
  prilohy: [],
});

const modalTitle = computed(() => {
  if (!isEditing.value) return 'Nový článek';
  return activeTab.value === 'preview' ? 'Náhled článku' : 'Upravit článek';
});

watch(
  () => [props.article, props.initialTab],
  ([val, tab]) => {
    activeTab.value = tab === 'preview' ? 'preview' : 'form';
    errorMessage.value = '';

    if (val) {
      isEditing.value = true;
      form.title = val.title || '';
      form.subtitle = val.subtitle || '';
      form.content = val.content || '';
      form.prilohy = Array.isArray(val.prilohy) ? [...val.prilohy] : [];
    } else {
      isEditing.value = false;
      form.title = '';
      form.subtitle = '';
      form.content = '';
      form.prilohy = [];
    }
  },
  { immediate: true }
);

const onKeydown = (e) => {
  if (e.key === 'Escape') emit('close');
};

onMounted(() => window.addEventListener('keydown', onKeydown));
onUnmounted(() => window.removeEventListener('keydown', onKeydown));

const getFilename = (url) => {
  if (!url) return '';
  const parts = url.split('/');
  return parts[parts.length - 1] || url;
};

const handleFileUpload = async (event) => {
  const file = event.target.files?.[0];
  if (!file) return;

  isUploading.value = true;
  errorMessage.value = '';
  try {
    const res = await api.uploadAttachment(file);
    const url = res.url || `/api/attachments/${res.filename}`;
    form.prilohy.push(url);
  } catch (err) {
    errorMessage.value =
      err.response?.data?.details?.file ||
      err.response?.data?.message ||
      'Nepodařilo se nahrát soubor.';
  } finally {
    isUploading.value = false;
    if (fileInputRef.value) {
      fileInputRef.value.value = '';
    }
  }
};

const addCustomUrl = () => {
  const val = customUrlInput.value.trim();
  if (!val) return;

  const isSafe =
    val.startsWith('https://') ||
    val.startsWith('http://') ||
    val.startsWith('/api/attachments/');

  if (!isSafe) {
    errorMessage.value = 'URL musí začínat na https://, http:// nebo /api/attachments/.';
    return;
  }

  errorMessage.value = '';
  form.prilohy.push(val);
  customUrlInput.value = '';
};

const removeAttachment = (index) => {
  form.prilohy.splice(index, 1);
};

const handleSubmit = async () => {
  errorMessage.value = '';
  isSaving.value = true;

  try {
    if (isEditing.value) {
      await api.updateNovinka(props.article.uid, form);
    } else {
      await api.createNovinka(form);
    }
    emit('saved');
  } catch (err) {
    if (err.response?.data?.details) {
      errorMessage.value = Object.values(err.response.data.details).join(' ');
    } else {
      errorMessage.value = err.response?.data?.message || 'Nepodařilo se uložit článek.';
    }
  } finally {
    isSaving.value = false;
  }
};
</script>
