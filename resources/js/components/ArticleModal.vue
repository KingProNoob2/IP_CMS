<template>
  <div class="cms-modal-backdrop" @click.self="$emit('close')">
    <div class="cms-modal">
      <!-- Hlavička modalu s přepínačem záložek -->
      <div class="cms-modal__header">
        <div style="display: flex; align-items: center; gap: 16px;">
          <h2 style="font-size: 1.35rem; margin: 0;">
            {{ isEditing ? 'Upravit článek' : 'Nový článek' }}
          </h2>
          <div style="display: flex; gap: 6px; background: var(--purple-light); padding: 3px; border-radius: var(--radius-pill);">
            <button 
              type="button" 
              class="pill" 
              :class="{ 'pill--accent': activeTab === 'form' }" 
              style="border: none; cursor: pointer;"
              @click="activeTab = 'form'"
            >
              ✏️ Formulář
            </button>
            <button 
              type="button" 
              class="pill" 
              :class="{ 'pill--accent': activeTab === 'preview' }" 
              style="border: none; cursor: pointer;"
              @click="activeTab = 'preview'"
            >
              👁️ Živý náhled
            </button>
          </div>
        </div>

        <button 
          type="button" 
          class="button-text" 
          style="font-size: 24px; cursor: pointer; line-height: 1;"
          @click="$emit('close')"
        >
          ×
        </button>
      </div>

      <!-- Tělo modalu -->
      <div class="cms-modal__body">
        <!-- ZÁLOŽKA 1: FORMULÁŘ -->
        <div v-show="activeTab === 'form'">
          <!-- Chybová hláška -->
          <div v-if="errorMessage" class="notice" style="border-left-color: #9b1c1c; background: #fdf2f2; color: #9b1c1c; margin-bottom: 20px;">
            ⚠️ {{ errorMessage }}
          </div>

          <form @submit.prevent="handleSubmit">
            <div class="form-group">
              <label for="title">Název článku (Title) *</label>
              <input 
                id="title"
                v-model="form.title" 
                type="text" 
                class="form-input" 
                placeholder="např. Výsledky charitativního běhu pro zvířata"
                required 
              />
            </div>

            <div class="form-group">
              <label for="subtitle">Podnadpis / Perex (Subtitle) *</label>
              <input 
                id="subtitle"
                v-model="form.subtitle" 
                type="text" 
                class="form-input" 
                placeholder="Stručný úvod nebo shrnutí článku..."
                required 
              />
            </div>

            <div class="form-group">
              <label for="content">Obsah článku (Content) *</label>
              <textarea 
                id="content"
                v-model="form.content" 
                rows="8" 
                class="form-input" 
                placeholder="Podrobný text článku..."
                required
              ></textarea>
            </div>

            <!-- Upload a správa příloh -->
            <div class="form-group" style="margin-top: 24px;">
              <label>Přílohy k článku (Upload souborů nebo externí URL)</label>
              
              <div style="display: flex; gap: 10px; align-items: center; margin-bottom: 12px; flex-wrap: wrap;">
                <input 
                  type="file" 
                  ref="fileInputRef" 
                  style="display: none;" 
                  accept="image/png,image/jpeg,image/webp,application/pdf,text/plain"
                  @change="handleFileUpload" 
                />
                
                <button 
                  type="button" 
                  class="button button-outline" 
                  style="padding: 8px 16px;"
                  :disabled="isUploading"
                  @click="fileInputRef.click()"
                >
                  <span v-if="isUploading" class="spinner" style="width: 14px; height: 14px;"></span>
                  <span v-else>📁 Vybrat soubor (obrázek / PDF)</span>
                </button>

                <!-- Možnost zadat URL ručně -->
                <div style="display: flex; gap: 8px; flex: 1; min-width: 200px;">
                  <input 
                    v-model="customUrlInput" 
                    type="url" 
                    class="form-input" 
                    placeholder="nebo vložte přímou URL https://..." 
                    style="padding: 8px 14px;"
                    @keydown.enter.prevent="addCustomUrl"
                  />
                  <button 
                    type="button" 
                    class="button button-secondary" 
                    style="padding: 8px 14px; font-size: 11px;"
                    @click="addCustomUrl"
                  >
                    Přidat
                  </button>
                </div>
              </div>

              <!-- Seznam přiložených souborů -->
              <div v-if="form.prilohy && form.prilohy.length > 0" style="display: flex; flex-direction: column; gap: 8px;">
                <div 
                  v-for="(url, idx) in form.prilohy" 
                  :key="idx" 
                  style="display: flex; align-items: center; justify-content: space-between; background: var(--lavender); border: 1px solid var(--line); border-radius: var(--radius-sm); padding: 8px 14px;"
                >
                  <div style="display: flex; align-items: center; gap: 10px; overflow: hidden;">
                    <span>📎</span>
                    <span style="font-size: 13px; font-weight: 600; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;">
                      {{ getFilename(url) }}
                    </span>
                  </div>
                  <div style="display: flex; align-items: center; gap: 10px;">
                    <a 
                      :href="api.resolveAttachmentUrl(url)" 
                      target="_blank" 
                      rel="noopener" 
                      class="button-text"
                      style="font-size: 11px;"
                    >
                      Otevřít ↗
                    </a>
                    <button 
                      type="button" 
                      class="cms-btn-icon cms-btn-delete" 
                      style="padding: 4px 10px; font-size: 11px;"
                      @click="removeAttachment(idx)"
                    >
                      Smazat
                    </button>
                  </div>
                </div>
              </div>
              <div v-else style="font-size: 12px; color: var(--muted); font-style: italic;">
                Žádné přiložené soubory.
              </div>
            </div>
          </form>
        </div>

        <!-- ZÁLOŽKA 2: ŽIVÝ NÁHLED (PREVIEW) -->
        <div v-show="activeTab === 'preview'" class="panel-box" style="background: var(--surface);">
          <div class="eyebrow">
            <span></span> Náhled publikovaného článku
          </div>
          <h1 style="font-size: 1.8rem; margin-bottom: 8px;">
            {{ form.title || 'Zatím nezadaný název článku' }}
          </h1>
          <p style="font-size: 14px; font-weight: 700; color: var(--purple); margin-bottom: 20px;">
            {{ form.subtitle || 'Zatím nezadaný podnadpis' }}
          </p>

          <div style="font-size: 15px; line-height: 1.7; color: var(--ink); white-space: pre-line; margin-bottom: 24px;">
            {{ form.content || 'Obsah článku je zatím prázdný...' }}
          </div>

          <div v-if="form.prilohy && form.prilohy.length > 0" class="notice">
            <strong>Přílohy k článku ({{ form.prilohy.length }}):</strong>
            <ul style="margin: 8px 0 0 16px; padding: 0;">
              <li v-for="(p, i) in form.prilohy" :key="i">
                {{ getFilename(p) }}
              </li>
            </ul>
          </div>
        </div>
      </div>

      <!-- Patička modalu s tlačítky -->
      <div class="cms-modal__footer">
        <button type="button" class="button button-outline" @click="$emit('close')">
          Zrušit
        </button>
        <button 
          type="button" 
          class="button button-primary" 
          :disabled="isSaving"
          @click="handleSubmit"
        >
          <span v-if="isSaving" class="spinner" style="width: 14px; height: 14px; border-top-color: #fff;"></span>
          <span v-else>{{ isEditing ? 'Uložit úpravy' : 'Publikovat novinku' }}</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, watch } from 'vue';
import { api } from '../services/api';

const props = defineProps({
  article: {
    type: Object,
    default: null,
  },
});

const emit = defineEmits(['close', 'saved']);

const activeTab = ref('form');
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

watch(
  () => props.article,
  (val) => {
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

const getFilename = (url) => {
  if (!url) return '';
  const parts = url.split('/');
  return parts[parts.length - 1];
};

const handleFileUpload = async (event) => {
  const file = event.target.files[0];
  if (!file) return;

  isUploading.value = true;
  errorMessage.value = '';
  try {
    const res = await api.uploadAttachment(file);
    const url = res.url || `/api/attachments/${res.filename}`;
    form.prilohy.push(url);
  } catch (err) {
    errorMessage.value = err.response?.data?.details?.file || err.response?.data?.message || 'Chyba při nahrávání souboru.';
  } finally {
    isUploading.value = false;
    if (fileInputRef.value) {
      fileInputRef.value.value = '';
    }
  }
};

const addCustomUrl = () => {
  if (!customUrlInput.value.trim()) return;
  form.prilohy.push(customUrlInput.value.trim());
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
