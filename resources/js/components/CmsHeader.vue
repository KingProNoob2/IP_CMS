<template>
  <header class="cms-header">
    <div class="cms-header__inner">
      <router-link to="/" class="cms-brand">
        <div class="cms-brand__logo">📰</div>
        <div>
          <div class="cms-brand__title">IP_<span>CMS</span></div>
          <span class="cms-brand__subtitle">Redakční systém novinek</span>
        </div>
      </router-link>

      <div class="cms-user-bar">
        <div class="cms-user-pill">
          <span class="status-dot"></span>
          <span>Redaktor: <strong>{{ user || 'admin' }}</strong></span>
        </div>

        <button 
          type="button" 
          class="button button-outline" 
          style="padding: 7px 16px; font-size: 11px;"
          @click="handleLogout"
        >
          Odhlásit se <span>→</span>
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
