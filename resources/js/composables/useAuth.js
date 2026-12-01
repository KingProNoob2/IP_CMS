import { ref, computed } from 'vue';
import { api } from '../services/api';

const token = ref(localStorage.getItem('cms_auth_token'));
const user = ref(localStorage.getItem('cms_auth_user') || '');

window.addEventListener('cms-auth-changed', () => {
  token.value = localStorage.getItem('cms_auth_token');
  user.value = localStorage.getItem('cms_auth_user') || '';
});

export function useAuth() {
  const isAuthenticated = computed(() => !!token.value);

  const completeSetup = async (payload) => {
    const data = await api.completeSetup(payload);
    token.value = data.token;
    user.value = data.user || payload.username;
    return data;
  };

  const login = async (username, password) => {
    const data = await api.login(username, password);
    token.value = data.token;
    user.value = data.user || username;
    return data;
  };

  const logout = async () => {
    await api.logout();
    token.value = null;
    user.value = '';
  };

  return {
    token,
    user,
    isAuthenticated,
    completeSetup,
    login,
    logout,
  };
}
