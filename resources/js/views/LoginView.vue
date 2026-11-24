<template>
  <div class="cms-app" style="justify-content: center; align-items: center; padding: 24px;">
    <div class="cms-modal" style="max-width: 440px; box-shadow: var(--shadow-soft);">
      <div class="cms-modal__header" style="justify-content: center; flex-direction: column; text-align: center; gap: 8px;">
        <div class="cms-brand__logo" style="width: 52px; height: 52px; font-size: 26px;">📰</div>
        <h1 style="font-size: 1.6rem; margin: 0;">IP_CMS Přihlášení</h1>
        <p style="font-size: 13px; color: var(--muted); margin: 0;">
          Zadejte své údaje pro přístup do redakčního systému
        </p>
      </div>

      <div class="cms-modal__body" style="padding: 28px;">
        <!-- Chybová hláška -->
        <div v-if="errorMessage" class="notice" style="border-left-color: #9b1c1c; background: #fdf2f2; color: #9b1c1c; margin-bottom: 20px;">
          ⚠️ {{ errorMessage }}
        </div>

        <form @submit.prevent="handleLogin">
          <div class="form-group">
            <label for="username">Uživatelské jméno</label>
            <input 
              id="username"
              v-model="username" 
              type="text" 
              class="form-input" 
              placeholder="admin"
              required 
              autofocus
            />
          </div>

          <div class="form-group" style="margin-bottom: 24px;">
            <label for="password">Heslo</label>
            <input 
              id="password"
              v-model="password" 
              type="password" 
              class="form-input" 
              placeholder="••••••••"
              required 
            />
          </div>

          <button 
            type="submit" 
            class="button button-primary" 
            style="width: 100%;"
            :disabled="isLoading"
          >
            <span v-if="isLoading" class="spinner" style="width: 14px; height: 14px; border-top-color: #fff;"></span>
            <span v-else>Přihlásit se do CMS <span>→</span></span>
          </button>
        </form>

        <div class="notice" style="margin-top: 24px; font-size: 12px; line-height: 1.5;">
          💡 <strong>Výchozí údaje administrátora:</strong><br>
          Uživatel: <code>admin</code> &bull; Heslo: <code>password123</code>
        </div>
      </div>
    </div>

    <!-- Toast notifikace -->
    <ToastContainer />
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuth } from '../composables/useAuth';
import { useToast } from '../composables/useToast';
import ToastContainer from '../components/ToastContainer.vue';

const router = useRouter();
const { login } = useAuth();
const { showError } = useToast();

const username = ref('admin');
const password = ref('password123');
const isLoading = ref(false);
const errorMessage = ref('');

const handleLogin = async () => {
  errorMessage.value = '';
  isLoading.value = true;
  try {
    await login(username.value, password.value);
    router.push('/');
  } catch (err) {
    const msg = err.response?.data?.message || 'Neplatné uživatelské jméno nebo heslo.';
    errorMessage.value = msg;
    showError(msg);
  } finally {
    isLoading.value = false;
  }
};
</script>
