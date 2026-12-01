<template>
  <header class="cms-header">
    <div class="cms-header__inner">
      <div class="cms-header__left">
        <router-link to="/" class="cms-brand">
          <span class="cms-brand__mark" aria-hidden="true">IP</span>
          <span class="cms-brand__name">IP_<span>CMS</span></span>
        </router-link>

        <nav class="cms-nav" aria-label="Hlavní navigace">
          <router-link to="/" class="cms-nav__link">Novinky</router-link>
          <router-link to="/zvirata" class="cms-nav__link">Odchycené kočky</router-link>
          <router-link to="/uzivatele" class="cms-nav__link">Uživatelé</router-link>
        </nav>
      </div>

      <div class="cms-header__right">
        <span class="cms-user-label">
          Přihlášen: <strong>{{ user || 'admin' }}</strong>
        </span>

        <button
          type="button"
          class="cms-btn cms-btn--secondary cms-btn--sm"
          @click="handleLogout"
        >
          Odhlásit se
        </button>
      </div>
    </div>
  </header>
</template>

<script setup>
import { useRouter } from 'vue-router';
import { useAuth } from '../composables/useAuth';

const router = useRouter();
const { user, logout } = useAuth();

const handleLogout = async () => {
  await logout();
  router.push('/login');
};
</script>
