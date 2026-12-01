<template>
  <div class="cms-login-shell">
    <div class="cms-login-card cms-login-card--wide">
      <div class="cms-login-card__head">
        <div class="cms-brand">
          <span class="cms-brand__mark" aria-hidden="true">IP</span>
          <span class="cms-brand__name">IP_<span>CMS</span></span>
        </div>

        <ol class="cms-wizard-steps" aria-label="Postup nastavení">
          <li
            class="cms-wizard-step"
            :class="{
              'cms-wizard-step--active': step === 1,
              'cms-wizard-step--done': step > 1,
            }"
          >
            <span class="cms-wizard-step__num">1</span>
            <span>Účet správce</span>
          </li>
          <li
            class="cms-wizard-step"
            :class="{ 'cms-wizard-step--active': step === 2 }"
          >
            <span class="cms-wizard-step__num">2</span>
            <span>Synchronizace</span>
          </li>
        </ol>

        <h1 class="cms-login-card__title">
          {{ step === 1 ? 'Prvotní nastavení' : 'Účet je připraven' }}
        </h1>
        <p class="cms-login-card__subtitle">
          {{
            step === 1
              ? 'V databázi zatím neexistuje žádný uživatel. Vytvořte první správcovský účet.'
              : 'Můžete rovnou stáhnout aktuální záznamy odchycených koček nebo pokračovat do administrace.'
          }}
        </p>
      </div>

      <div v-if="errorMessage" class="cms-banner cms-banner--error" role="alert">
        <span>{{ errorMessage }}</span>
      </div>

      <!-- Step 1: Create initial admin account -->
      <form v-if="step === 1" @submit.prevent="handleSetup">
        <div class="cms-field">
          <label for="setup-username" class="cms-field__label">Uživatelské jméno *</label>
          <input
            id="setup-username"
            v-model="form.username"
            type="text"
            class="cms-input"
            autocomplete="username"
            pattern="[A-Za-z0-9._-]+"
            maxlength="100"
            required
            autofocus
          />
          <span class="cms-field__hint">
            Povoleny jsou znaky A–Z, 0–9, tečka, podtržítko a pomlčka.
          </span>
        </div>

        <div class="cms-field">
          <label for="setup-name" class="cms-field__label">Zobrazované jméno</label>
          <input
            id="setup-name"
            v-model="form.name"
            type="text"
            class="cms-input"
            autocomplete="name"
            maxlength="255"
          />
          <span class="cms-field__hint">Nepovinné.</span>
        </div>

        <div class="cms-field">
          <label for="setup-password" class="cms-field__label">Heslo *</label>
          <input
            id="setup-password"
            v-model="form.password"
            type="password"
            class="cms-input"
            autocomplete="new-password"
            minlength="8"
            required
          />
          <span class="cms-field__hint">Minimálně 8 znaků.</span>
        </div>

        <div class="cms-field" style="margin-bottom: 20px;">
          <label for="setup-password-confirm" class="cms-field__label">Potvrzení hesla *</label>
          <input
            id="setup-password-confirm"
            v-model="form.passwordConfirmation"
            type="password"
            class="cms-input"
            autocomplete="new-password"
            minlength="8"
            required
          />
        </div>

        <button
          type="submit"
          class="cms-btn cms-btn--primary"
          style="width: 100%;"
          :disabled="isSubmitting"
        >
          <span v-if="isSubmitting" class="cms-spinner"></span>
          <span>{{ isSubmitting ? 'Vytváření účtu...' : 'Vytvořit účet a pokračovat' }}</span>
        </button>
      </form>

      <!-- Step 2: Optional initial scrape & finish -->
      <div v-else>
        <div class="cms-banner cms-banner--success" role="status">
          <span>Účet <strong>{{ createdUser }}</strong> byl úspěšně vytvořen a přihlášen.</span>
        </div>

        <div v-if="scrapeSummary" class="cms-banner" role="status">
          <span>{{ scrapeSummary }}</span>
        </div>

        <div class="cms-wizard-actions">
          <button
            type="button"
            class="cms-btn cms-btn--secondary"
            style="width: 100%;"
            :disabled="isScraping"
            @click="handleInitialScrape"
          >
            <span v-if="isScraping" class="cms-spinner"></span>
            <span>
              {{
                isScraping
                  ? 'Stahování dat z frydekmistek.cz...'
                  : 'Stáhnout odchycené kočky z frydekmistek.cz'
              }}
            </span>
          </button>

          <button
            type="button"
            class="cms-btn cms-btn--primary"
            style="width: 100%;"
            :disabled="isScraping"
            @click="finishWizard"
          >
            Přejít do CMS
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuth } from '../composables/useAuth';
import { api } from '../services/api';
import { markSetupCompleted } from '../router';

const router = useRouter();
const { completeSetup } = useAuth();

const step = ref(1);
const isSubmitting = ref(false);
const isScraping = ref(false);
const errorMessage = ref('');
const createdUser = ref('');
const scrapeSummary = ref('');

const form = reactive({
  username: '',
  name: '',
  password: '',
  passwordConfirmation: '',
});

const handleSetup = async () => {
  errorMessage.value = '';

  const trimmedUsername = form.username.trim();
  if (!/^[A-Za-z0-9._-]+$/.test(trimmedUsername)) {
    errorMessage.value =
      'Uživatelské jméno může obsahovat pouze písmena, číslice, tečku, podtržítko a pomlčku.';
    return;
  }

  if (form.password.length < 8) {
    errorMessage.value = 'Heslo musí mít alespoň 8 znaků.';
    return;
  }

  if (form.password !== form.passwordConfirmation) {
    errorMessage.value = 'Zadaná hesla se neshodují.';
    return;
  }

  isSubmitting.value = true;
  try {
    const data = await completeSetup({
      username: trimmedUsername,
      name: form.name.trim(),
      password: form.password,
      password_confirmation: form.passwordConfirmation,
    });

    markSetupCompleted();
    createdUser.value = data.user || trimmedUsername;
    step.value = 2;
  } catch (err) {
    if (err.response?.status === 403) {
      markSetupCompleted();
      router.replace({ name: 'cms.login' });
      return;
    }

    const details = err.response?.data?.details;
    if (details && typeof details === 'object') {
      errorMessage.value = Object.values(details).join(' ');
    } else {
      errorMessage.value =
        err.response?.data?.message || 'Nepodařilo se dokončit prvotní nastavení.';
    }
  } finally {
    isSubmitting.value = false;
  }
};

const handleInitialScrape = async () => {
  errorMessage.value = '';
  scrapeSummary.value = '';
  isScraping.value = true;
  try {
    const result = await api.scrapeAnimals({ pages: 1, downloadImages: true });
    scrapeSummary.value = `Synchronizováno ${result.animals_found} záznamů (${result.created} nových, ${result.images_downloaded} stažených fotografií).`;
  } catch (err) {
    errorMessage.value =
      err.response?.data?.message || 'Synchronizaci z frydekmistek.cz se nepodařilo dokončit.';
  } finally {
    isScraping.value = false;
  }
};

const finishWizard = () => {
  router.push({ name: 'cms.dashboard' });
};
</script>
