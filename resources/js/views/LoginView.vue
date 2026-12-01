<template>
  <div class="cms-login-shell">
    <div class="cms-login-card">
      <div class="cms-login-card__head">
        <div class="cms-brand">
          <span class="cms-brand__mark" aria-hidden="true">IP</span>
          <span class="cms-brand__name">IP_<span>CMS</span></span>
        </div>
        <h1 class="cms-login-card__title">Přihlášení</h1>
        <p class="cms-login-card__subtitle">
          Správa novinek, odchycených koček a uživatelských účtů.
        </p>
      </div>

      <div v-if="errorMessage" class="cms-banner cms-banner--error" role="alert">
        <span>{{ errorMessage }}</span>
      </div>

      <form @submit.prevent="handleLogin">
        <div class="cms-field">
          <label for="login-username" class="cms-field__label">Uživatelské jméno</label>
          <input
            id="login-username"
            v-model="username"
            type="text"
            class="cms-input"
            autocomplete="username"
            required
            autofocus
          />
        </div>

        <div class="cms-field" style="margin-bottom: 20px;">
          <label for="login-password" class="cms-field__label">Heslo</label>
          <input
            id="login-password"
            v-model="password"
            type="password"
            class="cms-input"
            autocomplete="current-password"
            required
          />
        </div>

        <button
          type="submit"
          class="cms-btn cms-btn--primary"
          style="width: 100%;"
          :disabled="isLoading"
        >
          <span v-if="isLoading" class="cms-spinner"></span>
          <span>{{ isLoading ? 'Přihlašování...' : 'Přihlásit se' }}</span>
        </button>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuth } from '../composables/useAuth';

const router = useRouter();
const { login } = useAuth();

const username = ref('');
const password = ref('');
const isLoading = ref(false);
const errorMessage = ref('');

const handleLogin = async () => {
  errorMessage.value = '';
  isLoading.value = true;
  try {
    await login(username.value.trim(), password.value);
    router.push('/');
  } catch (err) {
    errorMessage.value =
      err.response?.data?.message || 'Neplatné uživatelské jméno nebo heslo.';
  } finally {
    isLoading.value = false;
  }
};
</script>
