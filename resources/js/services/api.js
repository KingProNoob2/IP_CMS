import axios from 'axios';

// Protože frontend běží přímo v Laravelu, voláme relativní URL '/api'
const apiClient = axios.create({
  baseURL: '/api',
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
});

// Automatické přidání Sanctum Bearer tokenu
apiClient.interceptors.request.use((config) => {
  const token = localStorage.getItem('cms_auth_token');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

// Globální zachycení 401 (neplatný token)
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
  // Autentizace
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
      // Ignorovat chybu sítě při odhlášení
    } finally {
      localStorage.removeItem('cms_auth_token');
      localStorage.removeItem('cms_auth_user');
      window.dispatchEvent(new Event('cms-auth-changed'));
    }
  },

  // Novinky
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
    const res = await apiClient.delete(`/novinky/${uid}`);
    return res.data;
  },

  // Upload příloh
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
    if (!pathOrUrl) return '';
    if (pathOrUrl.startsWith('http://') || pathOrUrl.startsWith('https://')) {
      return pathOrUrl;
    }
    return pathOrUrl.startsWith('/') ? pathOrUrl : `/${pathOrUrl}`;
  },
};

export default apiClient;
