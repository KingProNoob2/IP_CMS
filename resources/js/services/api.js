import axios from 'axios';

const apiClient = axios.create({
  baseURL: '/api',
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
});

// Attach Sanctum Bearer token to every outgoing request
apiClient.interceptors.request.use((config) => {
  const token = localStorage.getItem('cms_auth_token');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

// Clear stale credentials on 401 so App.vue redirects to /login (or /setup)
apiClient.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response && error.response.status === 401) {
      if (localStorage.getItem('cms_auth_token')) {
        localStorage.removeItem('cms_auth_token');
        localStorage.removeItem('cms_auth_user');
        window.dispatchEvent(new Event('cms-auth-changed'));
      }
    }
    return Promise.reject(error);
  }
);

export const api = {
  // First-Run Setup
  async getSetupStatus() {
    const res = await apiClient.get('/setup/status');
    return res.data;
  },

  async completeSetup({ username, name = '', password, password_confirmation }) {
    const payload = {
      username,
      password,
      password_confirmation,
    };
    if (name && name.trim()) {
      payload.name = name.trim();
    }
    const res = await apiClient.post('/setup', payload);
    if (res.data?.token) {
      localStorage.setItem('cms_auth_token', res.data.token);
      localStorage.setItem('cms_auth_user', res.data.user || username);
      window.dispatchEvent(new Event('cms-auth-changed'));
    }
    return res.data;
  },

  // Authentication
  async login(username, password) {
    const res = await apiClient.post('/auth/login', { username, password });
    if (res.data?.token) {
      localStorage.setItem('cms_auth_token', res.data.token);
      localStorage.setItem('cms_auth_user', res.data.user || username);
      window.dispatchEvent(new Event('cms-auth-changed'));
    }
    return res.data;
  },

  async logout() {
    try {
      await apiClient.post('/auth/logout');
    } catch {
      // Ignore network or already-expired token errors on logout
    } finally {
      localStorage.removeItem('cms_auth_token');
      localStorage.removeItem('cms_auth_user');
      window.dispatchEvent(new Event('cms-auth-changed'));
    }
  },

  // Novinky (News)
  async getNovinky() {
    const res = await apiClient.get('/novinky');
    return res.data;
  },

  async getNovinka(uid) {
    const res = await apiClient.get(`/novinky/${uid}`);
    return res.data;
  },

  async createNovinka(formData) {
    const payload = {
      Title: formData.title,
      Subtitle: formData.subtitle,
      Content: formData.content,
      Přílohy: formData.prilohy && formData.prilohy.length > 0 ? formData.prilohy : null,
    };
    const res = await apiClient.post('/novinky', payload);
    return res.data;
  },

  async updateNovinka(uid, formData) {
    const payload = {
      Title: formData.title,
      Subtitle: formData.subtitle,
      Content: formData.content,
      Přílohy: formData.prilohy && formData.prilohy.length > 0 ? formData.prilohy : null,
    };
    const res = await apiClient.put(`/novinky/${uid}`, payload);
    return res.data;
  },

  async deleteNovinka(uid) {
    await apiClient.delete(`/novinky/${uid}`);
  },

  // Scraped Animals (read-only mirror from frydekmistek.cz)
  async getAnimals(search = '') {
    const params = {};
    if (search.trim()) {
      params.search = search.trim();
    }
    const res = await apiClient.get('/zvirata', { params });
    return res.data;
  },

  async scrapeAnimals({ pages = 1, downloadImages = true } = {}) {
    const res = await apiClient.post('/zvirata/scrape', {
      pages,
      download_images: downloadImages,
    });
    return res.data;
  },

  // Users Management
  async getUsers() {
    const res = await apiClient.get('/users');
    return res.data?.users || [];
  },

  async createUser(username, password) {
    const res = await apiClient.post('/users', { username, password });
    return res.data;
  },

  async updateUserPassword(username, password) {
    const res = await apiClient.put(`/users/${encodeURIComponent(username)}`, { password });
    return res.data;
  },

  async deleteUser(username) {
    const res = await apiClient.delete(`/users/${encodeURIComponent(username)}`);
    return res.data;
  },

  // Attachments
  async uploadAttachment(file) {
    const formData = new FormData();
    formData.append('file', file);

    const res = await apiClient.post('/attachments', formData, {
      headers: {
        'Content-Type': 'multipart/form-data',
      },
    });
    return res.data;
  },

  resolveAttachmentUrl(pathOrUrl) {
    if (typeof pathOrUrl !== 'string') return '';
    const trimmed = pathOrUrl.trim();
    if (!trimmed || trimmed.startsWith('//')) return '';
    if (/^\/api\/attachments\/[A-Za-z0-9._-]+$/.test(trimmed) && !trimmed.includes('..')) {
      return trimmed;
    }
    if (trimmed.startsWith('https://') || trimmed.startsWith('http://')) {
      return trimmed;
    }
    return '';
  },
};

export default apiClient;
