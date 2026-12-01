<template>
  <router-view />
  <ToastContainer />
</template>

<script setup>
import { watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuth } from './composables/useAuth';
import ToastContainer from './components/ToastContainer.vue';

const route = useRoute();
const router = useRouter();
const { isAuthenticated } = useAuth();

// Redirect immediately to /login if a Bearer token expires or gets revoked (401)
watch(isAuthenticated, (loggedIn) => {
  if (!loggedIn && route.meta?.requiresAuth) {
    router.replace({ name: 'cms.login' });
  }
});
</script>
