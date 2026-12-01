<template>
  <div class="cms-shell">
    <CmsHeader />

    <main class="cms-main">
      <div class="cms-page-head">
        <div>
          <h1 class="cms-page-head__title">Uživatelé</h1>
          <p class="cms-page-head__meta">
            {{ pluralizeCs(users.length, 'účet', 'účty', 'účtů') }} s přístupem do administrace
          </p>
        </div>

        <button
          type="button"
          class="cms-btn cms-btn--secondary"
          :disabled="isLoading"
          @click="loadUsers"
        >
          Obnovit
        </button>
      </div>

      <div class="cms-users-layout">
        <!-- Users list -->
        <div>
          <div v-if="isLoading" class="cms-state-box">
            <div class="cms-spinner cms-spinner--lg"></div>
            <p class="cms-muted-text" style="margin: 0;">Načítám uživatele...</p>
          </div>

          <div v-else-if="fetchError" class="cms-banner cms-banner--error">
            <span>{{ fetchError }}</span>
            <button type="button" class="cms-btn cms-btn--secondary cms-btn--sm" @click="loadUsers">
              Zkusit znovu
            </button>
          </div>

          <div v-else class="cms-panel">
            <div class="cms-table-scroll">
              <table class="cms-table">
                <thead>
                  <tr>
                    <th>Uživatelské jméno</th>
                    <th style="text-align: right; width: 220px;">Akce</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="username in users" :key="username">
                    <td>
                      <strong style="color: var(--ink);">{{ username }}</strong>
                      <span
                        v-if="username === currentUser"
                        class="cms-tag"
                        style="margin-left: 8px;"
                      >
                        vy
                      </span>
                    </td>
                    <td style="text-align: right;">
                      <div class="cms-row-actions">
                        <button
                          type="button"
                          class="cms-btn cms-btn--secondary cms-btn--sm"
                          @click="openPasswordModal(username)"
                        >
                          Změnit heslo
                        </button>
                        <button
                          type="button"
                          class="cms-btn cms-btn--danger-ghost cms-btn--sm"
                          :disabled="username === currentUser"
                          :title="username === currentUser ? 'Vlastní účet nelze smazat' : 'Smazat účet'"
                          @click="userToDelete = username"
                        >
                          Smazat
                        </button>
                      </div>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Create user form -->
        <aside class="cms-card-box">
          <h2 class="cms-card-box__title">Nový uživatel</h2>

          <div v-if="createError" class="cms-banner cms-banner--error">
            <span>{{ createError }}</span>
          </div>

          <form @submit.prevent="handleCreateUser">
            <div class="cms-field">
              <label for="new-username" class="cms-field__label">Uživatelské jméno</label>
              <input
                id="new-username"
                v-model="newUsername"
                type="text"
                class="cms-input"
                required
              />
              <span class="cms-field__hint">Písmena, číslice, tečka, pomlčka nebo podtržítko.</span>
            </div>

            <div class="cms-field" style="margin-bottom: 18px;">
              <label for="new-password" class="cms-field__label">Heslo</label>
              <input
                id="new-password"
                v-model="newPassword"
                type="password"
                class="cms-input"
                minlength="6"
                required
              />
              <span class="cms-field__hint">Minimálně 6 znaků.</span>
            </div>

            <button
              type="submit"
              class="cms-btn cms-btn--primary"
              style="width: 100%;"
              :disabled="isCreating"
            >
              <span v-if="isCreating" class="cms-spinner"></span>
              <span>Vytvořit účet</span>
            </button>
          </form>
        </aside>
      </div>
    </main>

    <!-- Change Password Modal -->
    <div v-if="passwordTarget" class="cms-modal-backdrop" @click.self="passwordTarget = null">
      <div class="cms-modal cms-modal--sm" role="dialog" aria-modal="true" aria-label="Změnit heslo">
        <div class="cms-modal__header">
          <h3 class="cms-modal__title">Změnit heslo: {{ passwordTarget }}</h3>
          <button
            type="button"
            class="cms-modal__close"
            aria-label="Zavřít"
            @click="passwordTarget = null"
          >
            <svg class="cms-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="18" y1="6" x2="6" y2="18" />
              <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
          </button>
        </div>

        <form @submit.prevent="handleUpdatePassword">
          <div class="cms-modal__body">
            <div v-if="passwordError" class="cms-banner cms-banner--error">
              <span>{{ passwordError }}</span>
            </div>

            <div class="cms-field">
              <label for="edit-password" class="cms-field__label">Nové heslo</label>
              <input
                id="edit-password"
                v-model="updatedPassword"
                type="password"
                class="cms-input"
                minlength="6"
                required
                autofocus
              />
              <span class="cms-field__hint">Minimálně 6 znaků.</span>
            </div>
          </div>

          <div class="cms-modal__footer">
            <button type="button" class="cms-btn cms-btn--secondary" @click="passwordTarget = null">
              Zrušit
            </button>
            <button type="submit" class="cms-btn cms-btn--primary" :disabled="isUpdatingPassword">
              <span v-if="isUpdatingPassword" class="cms-spinner"></span>
              <span>Uložit heslo</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <ConfirmModal
      v-if="userToDelete"
      heading="Smazat uživatele"
      message="Opravdu chcete odstranit tento účet? Všechny aktivní přihlašovací tokeny budou zneplatněny."
      :title="userToDelete"
      confirm-text="Smazat účet"
      :is-deleting="isDeleting"
      @confirm="executeDelete"
      @cancel="userToDelete = null"
    />
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { api } from '../services/api';
import { useAuth } from '../composables/useAuth';
import { useToast } from '../composables/useToast';
import { pluralizeCs } from '../utils/format';
import CmsHeader from '../components/CmsHeader.vue';
import ConfirmModal from '../components/ConfirmModal.vue';

const { user: currentUser } = useAuth();
const { showSuccess, showError } = useToast();

const users = ref([]);
const isLoading = ref(true);
const fetchError = ref('');

const newUsername = ref('');
const newPassword = ref('');
const isCreating = ref(false);
const createError = ref('');

const passwordTarget = ref(null);
const updatedPassword = ref('');
const isUpdatingPassword = ref(false);
const passwordError = ref('');

const userToDelete = ref(null);
const isDeleting = ref(false);

const loadUsers = async () => {
  isLoading.value = true;
  fetchError.value = '';
  try {
    users.value = await api.getUsers();
  } catch (err) {
    fetchError.value = err.response?.data?.message || 'Nepodařilo se načíst seznam uživatelů.';
  } finally {
    isLoading.value = false;
  }
};

const handleCreateUser = async () => {
  createError.value = '';
  isCreating.value = true;
  try {
    await api.createUser(newUsername.value.trim(), newPassword.value);
    showSuccess(`Účet „${newUsername.value.trim()}“ byl vytvořen.`);
    newUsername.value = '';
    newPassword.value = '';
    await loadUsers();
  } catch (err) {
    if (err.response?.data?.details) {
      createError.value = Object.values(err.response.data.details).join(' ');
    } else {
      createError.value = err.response?.data?.message || 'Nepodařilo se vytvořit uživatele.';
    }
  } finally {
    isCreating.value = false;
  }
};

const openPasswordModal = (username) => {
  passwordTarget.value = username;
  updatedPassword.value = '';
  passwordError.value = '';
};

const handleUpdatePassword = async () => {
  if (!passwordTarget.value) return;
  passwordError.value = '';
  isUpdatingPassword.value = true;
  try {
    await api.updateUserPassword(passwordTarget.value, updatedPassword.value);
    showSuccess(`Heslo pro účet „${passwordTarget.value}“ bylo změněno.`);
    passwordTarget.value = null;
  } catch (err) {
    if (err.response?.data?.details) {
      passwordError.value = Object.values(err.response.data.details).join(' ');
    } else {
      passwordError.value = err.response?.data?.message || 'Nepodařilo se změnit heslo.';
    }
  } finally {
    isUpdatingPassword.value = false;
  }
};

const executeDelete = async () => {
  if (!userToDelete.value) return;
  isDeleting.value = true;
  try {
    await api.deleteUser(userToDelete.value);
    showSuccess(`Účet „${userToDelete.value}“ byl smazán.`);
    userToDelete.value = null;
    await loadUsers();
  } catch (err) {
    showError(err.response?.data?.message || 'Nepodařilo se smazat uživatele.');
  } finally {
    isDeleting.value = false;
  }
};

onMounted(loadUsers);
</script>
