import { createRouter, createWebHistory } from 'vue-router';
import CmsDashboardView from '../views/CmsDashboardView.vue';
import AnimalsView from '../views/AnimalsView.vue';
import UsersView from '../views/UsersView.vue';
import LoginView from '../views/LoginView.vue';
import SetupView from '../views/SetupView.vue';
import { api } from '../services/api';

let cachedNeedsSetup = null;

export function markSetupCompleted() {
  cachedNeedsSetup = false;
}

window.addEventListener('cms-auth-changed', () => {
  if (!localStorage.getItem('cms_auth_token')) {
    cachedNeedsSetup = null;
  }
});

async function checkNeedsSetup() {
  if (cachedNeedsSetup !== null) {
    return cachedNeedsSetup;
  }

  try {
    const data = await api.getSetupStatus();
    cachedNeedsSetup = Boolean(data?.needs_setup);
  } catch {
    cachedNeedsSetup = false;
  }

  return cachedNeedsSetup;
}

const routes = [
  {
    path: '/setup',
    name: 'cms.setup',
    component: SetupView,
    meta: { setupOnly: true, title: 'Prvotní nastavení — IP_CMS' },
  },
  {
    path: '/',
    name: 'cms.dashboard',
    component: CmsDashboardView,
    meta: { requiresAuth: true, title: 'Novinky — IP_CMS' },
  },
  {
    path: '/zvirata',
    name: 'cms.animals',
    component: AnimalsView,
    meta: { requiresAuth: true, title: 'Odchycené kočky — IP_CMS' },
  },
  {
    path: '/uzivatele',
    name: 'cms.users',
    component: UsersView,
    meta: { requiresAuth: true, title: 'Uživatelé — IP_CMS' },
  },
  {
    path: '/login',
    name: 'cms.login',
    component: LoginView,
    meta: { guestOnly: true, title: 'Přihlášení — IP_CMS' },
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/',
  },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior() {
    return { top: 0 };
  },
});

router.beforeEach(async (to, from, next) => {
  if (to.meta.title) {
    document.title = to.meta.title;
  }

  const needsSetup = await checkNeedsSetup();

  if (needsSetup) {
    if (localStorage.getItem('cms_auth_token')) {
      localStorage.removeItem('cms_auth_token');
      localStorage.removeItem('cms_auth_user');
      window.dispatchEvent(new Event('cms-auth-changed'));
    }

    if (to.name !== 'cms.setup') {
      next({ name: 'cms.setup' });
    } else {
      next();
    }
    return;
  }

  const token = localStorage.getItem('cms_auth_token');

  if (to.meta.setupOnly) {
    next(token ? { name: 'cms.dashboard' } : { name: 'cms.login' });
  } else if (to.meta.requiresAuth && !token) {
    next({ name: 'cms.login' });
  } else if (to.meta.guestOnly && token) {
    next({ name: 'cms.dashboard' });
  } else {
    next();
  }
});

export default router;
